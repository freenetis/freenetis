<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<title>{{ __('registration.title') }} - {{ $document->member->name }}</title>
<style>
@page { margin: 16mm 15mm; }
body { margin: 0; font-family: 'DejaVu Serif', serif; font-size: 14px; line-height: 1.2; color: #000; background: #fff; }
@media screen { body { margin: 8mm; } }
@media dompdf { body, .member { font-size: 12.6px; line-height: 1; } }
.page { width: 18cm; }
.header { width: 100%; border-collapse: collapse; }
.header td { padding: 1px; vertical-align: top; }
.association { margin-left: auto; }
h1 { margin: 1em 0; font-size: 1.5em; text-align: center; }
.member { width: 100%; border: 1px solid #000; border-collapse: separate; border-spacing: 0; }
.member td { padding: 5px; border: 1px solid #000; vertical-align: middle; text-align: center; font-weight: normal; }
.member td.label { text-align: left; }
.text { font-weight: bold; }
.applicant { margin-top: 3em; font-size: 1.1em; text-align: right; }
.decision { margin-top: 50px; font-size: 1.2em; font-weight: bold; text-align: center; page-break-after: avoid; }
.dots { font-weight: bold; page-break-inside: avoid; }
</style>
</head>
<body>
<div class="page">
@php($place = $document->operator->addressPoint)
<table class="header"><tr>
<td style="width: 50%">@if ($logo !== null)<img src="{{ $logo }}" width="274" height="101" alt="">@endif</td>
<td style="width: 50%"><table class="association">
<tr><td colspan="2"><b>{{ $document->operator->name }}</b></td></tr>
@if ($document->operator->organization_identifier)
<tr><td>{{ __('registration.organization_identifier') }}:</td><td><b>{{ $document->operator->organization_identifier }}</b></td></tr>
@endif
@if ($document->operator->vat_organization_identifier)
<tr><td>{{ __('registration.vat_organization_identifier') }}:</td><td><b>{{ $document->operator->vat_organization_identifier }}</b></td></tr>
@endif
@if ($document->bankAccount !== null)
<tr><td>{{ __('registration.account_number') }}:</td><td><b>{{ $document->bankAccount }}</b></td></tr>
@endif
<tr><td colspan="2"><b>{{ $place?->street?->street }} {{ $place?->street_number }}</b></td></tr>
<tr><td colspan="2"><b>{{ $place?->town?->zip_code }} {{ $place?->town?->town }}</b></td></tr>
</table></td>
</tr></table>
<h1>{{ __('registration.heading') }}</h1>
<div class="text">{!! $info !!}</div>
@php($place = $document->member->addressPoint)
@php($user = $document->member->mainUser)
<table class="member">
<tr>
<td class="label"><b>{{ __('registration.name') }}</b></td>
<td>{{ $document->member->name }}</td>
<td class="label"><b>{{ __('registration.member_id') }}</b><br>({{ __('registration.member_id_note') }})</td>
<td><b>{{ $document->member->id }}</b></td>
</tr>
<tr>
<td class="label"><b>{{ __('registration.place') }}</b> ({{ __('registration.place_note') }})</td>
<td>{{ $place?->street?->street }} {{ $place?->street_number }}<br>{{ $place?->town?->town }}@if ($place?->town?->quarter)-{{ $place->town->quarter }}@endif<br>{{ $place?->town?->zip_code }}</td>
<td class="label"><b>{{ __('registration.email') }}</b></td>
<td>{{ $document->email }}</td>
</tr>
<tr>
<td class="label"><b>{{ __('registration.birthday') }}</b></td>
<td>{{ $user?->birthday?->isoFormat('D. M. YYYY') }}</td>
<td class="label"><b>{{ __('registration.phone') }}</b></td>
<td>@foreach ($document->phones as $phone){{ $phone }}@unless ($loop->last)<br>@endunless @endforeach</td>
</tr>
<tr>
@if ($document->symbols === null)
<td></td><td></td>
@else
<td class="label"><b>{{ __('registration.variable_symbol') }}</b></td>
<td>@foreach ($document->symbols as $symbol){{ $symbol }}@unless ($loop->last)<br>@endunless @endforeach</td>
@endif
<td class="label"><b>{{ __('registration.other_contacts') }}</b></td>
<td>@foreach ($document->otherContacts as $contact){{ $contact }}@unless ($loop->last)<br>@endunless @endforeach</td>
</tr>
@if ($document->subnets !== null)
<tr>
<td class="label"><b>{{ __('registration.subnet') }}</b></td>
<td>@foreach ($document->subnets as $subnet){{ $subnet }}@unless ($loop->last)<br>@endunless @endforeach</td>
<td class="label"><b>{{ __('registration.engineer') }}</b></td>
<td>{{ implode(', ', $document->engineers ?? []) }}</td>
</tr>
@endif
<tr>
<td class="label"><b>{{ __('registration.entrance_date') }}</b></td>
<td>{{ $document->entranceDate?->isoFormat('D. M. YYYY') }}</td>
<td></td><td></td>
</tr>
</table>
<div class="text">{!! $license !!}</div>
<p class="applicant dots">{{ __('registration.applicant_signature') }} : ........................................</p>
<p class="decision">{{ __('registration.decision') }}</p>
<p class="dots">{{ __('registration.adopted_on') }}: .........................................</p>
<p class="dots">{{ __('registration.signature_and_stamp') }}: .........................................</p>
</div>
</body>
</html>
