<?php

namespace App\Services\Delivery;

use App\Models\Delivery;
use App\Models\DeliveryRoute;
use Illuminate\Validation\ValidationException;

class RouteVehicleValidator
{
    /**
     * Keep the user's route and vehicle. A route's vehicle is only a fallback
     * when no vehicle was selected. Any truck can run any route.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeDeliverySelection(array $data, ?Delivery $delivery = null): array
    {
        $routeId = array_key_exists('route_id', $data)
            ? $data['route_id']
            : $delivery?->route_id;
        $vehicleId = array_key_exists('vehicle_id', $data)
            ? $data['vehicle_id']
            : $delivery?->vehicle_id;

        if ($routeId && ! $vehicleId) {
            $route = DeliveryRoute::find($routeId);
            if ($route?->vehicle_id) {
                $vehicleId = (int) $route->vehicle_id;
            }
        }

        $data['route_id'] = $routeId ?: null;
        $data['vehicle_id'] = $vehicleId ?: null;

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function normalizeScheduleSelection(array $data): array
    {
        $vehicleId = $data['vehicle_id'] ?? null;

        if (! empty($data['route_id']) && ! $vehicleId) {
            $route = DeliveryRoute::find($data['route_id']);
            if ($route?->vehicle_id) {
                $vehicleId = (int) $route->vehicle_id;
            }
        }

        if (! $vehicleId) {
            throw ValidationException::withMessages([
                'vehicle_id' => 'Select a vehicle for this schedule.',
            ]);
        }

        $data['vehicle_id'] = $vehicleId;

        return $data;
    }
}
