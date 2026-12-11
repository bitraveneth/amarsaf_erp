<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryRoute;
use App\Models\LogisticsMasterOption;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DeliveryRouteController extends Controller
{
    public function index()
    {
        $routes = DeliveryRoute::with('vehicle')->orderBy('name')->get();
        $vehicles = Vehicle::where('is_active', true)->orderBy('name')->get();
        $districts = [];
        $areas = collect();
        if (Schema::hasTable('logistics_master_options')) {
            $districts = LogisticsMasterOption::names(LogisticsMasterOption::DISTRICT);
            $areas = LogisticsMasterOption::query()
                ->where('kind', LogisticsMasterOption::AREA)
                ->with('parent')
                ->orderBy('name')
                ->get()
                ->map(fn (LogisticsMasterOption $area) => [
                    'name' => $area->name,
                    'district' => $area->parent?->name,
                ])
                ->values();
        }

        return view('admin.deliveries.routes', compact('routes', 'vehicles', 'districts', 'areas'));
    }

    public function store(Request $request)
    {
        $request->merge([
            'name' => trim((string) $request->input('name')),
            'zone' => $this->normalizedNullableString($request->input('zone')),
            'area' => $this->normalizedNullableString($request->input('area')),
            'day' => $this->normalizedNullableString($request->input('day')),
            'driver' => $this->normalizedNullableString($request->input('driver')),
        ]);

        $districts = LogisticsMasterOption::names(LogisticsMasterOption::DISTRICT);
        $zoneRules = ['nullable', 'string', 'max:255'];
        if ($districts !== []) {
            $zoneRules[] = Rule::in($districts);
        }

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'zone' => $zoneRules,
            'area' => 'nullable|string|max:255',
            'day' => 'nullable|string|max:50',
            'vehicle_id' => [
                'nullable',
                Rule::exists('vehicles', 'id')->where(function ($query) {
                    $query->where('is_active', true);
                }),
            ],
            'driver' => 'nullable|string|max:255',
        ]);

        $this->ensureAreaBelongsToDistrict($data);
        $this->ensureRouteDefinitionIsUnique($data);

        if (! Schema::hasColumn('delivery_routes', 'area')) {
            unset($data['area']);
        }

        DeliveryRoute::create($data);

        return redirect()->route('admin.delivery-routes.index')->with('status', 'Route saved.');
    }

    protected function ensureRouteDefinitionIsUnique(array $data): void
    {
        $exists = DeliveryRoute::query()
            ->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $data['name'])])
            ->whereRaw('LOWER(COALESCE(zone, \'\')) = ?', [mb_strtolower((string) ($data['zone'] ?? ''))])
            ->when(
                Schema::hasColumn('delivery_routes', 'area'),
                fn ($query) => $query->whereRaw('LOWER(COALESCE(area, \'\')) = ?', [mb_strtolower((string) ($data['area'] ?? ''))])
            )
            ->whereRaw('LOWER(COALESCE(day, \'\')) = ?', [mb_strtolower((string) ($data['day'] ?? ''))])
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'name' => 'A delivery route with the same name, zone, and day already exists.',
            ]);
        }
    }

    protected function ensureAreaBelongsToDistrict(array $data): void
    {
        $area = $data['area'] ?? null;
        $zone = $data['zone'] ?? null;

        if (! $area) {
            return;
        }

        if (! $zone) {
            throw ValidationException::withMessages([
                'area' => 'Choose a district before choosing an area.',
            ]);
        }

        $belongs = LogisticsMasterOption::query()
            ->where('kind', LogisticsMasterOption::AREA)
            ->where('name', $area)
            ->whereHas('parent', fn ($query) => $query->where('name', $zone))
            ->exists();

        if (! $belongs) {
            throw ValidationException::withMessages([
                'area' => 'That area is not under the selected district.',
            ]);
        }
    }

    protected function normalizedNullableString($value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
