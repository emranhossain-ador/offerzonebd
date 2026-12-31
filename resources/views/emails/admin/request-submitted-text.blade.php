{{ $details['subject'] }}

OfferZoneBD — Admin request notification

Request type: {{ $details['request_type'] }}
Request/order ID: {{ $details['identifier'] }}
Customer: {{ $details['customer'] }}

@foreach ($details['fields'] as $field)
{{ $field['label'] }}: {{ $field['value'] }}
@endforeach
Current status: {{ $details['status'] }}
Submitted: {{ $details['submitted_at'] }}

Review request (admin sign-in required):
{{ $details['review_url'] }}

This is an automated OfferZoneBD notification.@if (empty($details['reply_to'])) Please do not reply to this email.@endif
