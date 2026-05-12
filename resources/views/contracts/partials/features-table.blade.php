<table style="width:100%; border-collapse:collapse; margin:14px 0; font-size:12px;">
    <thead>
        <tr>
            <th style="text-align:left; border-bottom:1px solid #888; padding:6px 4px;">Category</th>
            <th style="text-align:left; border-bottom:1px solid #888; padding:6px 4px;">Feature</th>
            <th style="text-align:right; border-bottom:1px solid #888; padding:6px 4px;">Price</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($project->categories as $category)
            @php $subtotal = (float) $category->features->sum('price'); @endphp
            @foreach ($category->features as $feature)
                <tr>
                    <td style="padding:4px; vertical-align:top;">
                        {{ $loop->first ? $category->name : '' }}
                    </td>
                    <td style="padding:4px;">
                        <strong>{{ $feature->name_en }}</strong>
                        <span dir="rtl" style="color:#666; margin-left:6px;">{{ $feature->name_ar }}</span>
                    </td>
                    <td style="padding:4px; text-align:right;">
                        {{ number_format((float) $feature->price, 2) }} {{ $project->currency }}
                    </td>
                </tr>
            @endforeach
            <tr>
                <td colspan="2" style="padding:4px; text-align:right; color:#666;">{{ $category->name }} subtotal</td>
                <td style="padding:4px; text-align:right; color:#666;">{{ number_format($subtotal, 2) }} {{ $project->currency }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
