<table class="ct-rows">
    @foreach($rows as $row)
        <tr @class(['ct-total' => $row['total']])>
            <td class="lbl">{{ $row['label'] }}</td>
            <td class="val">{{ $row['value'] }}</td>
        </tr>
    @endforeach
</table>
