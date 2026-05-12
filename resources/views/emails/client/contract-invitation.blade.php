<x-mail::message>
# Contract ready for your review

Hello,

{{ $partyName }} has prepared a contract for your review and signature:

**{{ $contract->title }}** (version {{ $contract->version }})

You can read the full agreement, download a PDF copy, and sign it electronically using the secure link below. The link is valid for 30 days.

<x-mail::button :url="$signedUrl">
Review &amp; sign contract
</x-mail::button>

If you have any questions, just reply to this email.

Thanks,<br>
{{ $partyName }}
</x-mail::message>
