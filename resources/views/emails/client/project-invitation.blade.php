<x-mail::message>
# Your project scope is ready

Hello,

The scope and pricing for **{{ $project->name }}** is ready for your review. The link below opens a read-only portal where you can browse the categories, features, and totals, and download a PDF copy. It is valid for 30 days.

<x-mail::button :url="$signedUrl">
Open project portal
</x-mail::button>

Reply to this email with any questions.

Thanks,<br>
{{ $project->team->profile_legal_name ?? $project->team->name ?? config('app.name') }}
</x-mail::message>
