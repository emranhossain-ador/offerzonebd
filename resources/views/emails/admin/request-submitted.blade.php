<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $details['subject'] }}</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f3f5f8;color:#182230;font-family:Arial,Helvetica,sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e4e8ef;border-radius:12px;overflow:hidden;">
        <tr>
            <td style="padding:22px 28px;background:#142b4a;color:#ffffff;">
                <div style="font-size:20px;font-weight:700;letter-spacing:.2px;">OfferZoneBD</div>
                <div style="margin-top:5px;font-size:13px;color:#d7e3f2;">Admin request notification</div>
            </td>
        </tr>
        <tr>
            <td style="padding:28px;">
                <div style="font-size:12px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#64748b;">{{ $details['request_type'] }}</div>
                <h1 style="margin:8px 0 6px;font-size:24px;line-height:1.3;color:#142b4a;">Request {{ $details['identifier'] }}</h1>
                <p style="margin:0 0 22px;font-size:15px;line-height:1.6;color:#475569;">A customer request was submitted. Review the current status below before taking action.</p>

                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="border-collapse:collapse;margin-bottom:20px;">
                    <tr>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;background:#f8fafc;width:34%;font-size:13px;font-weight:700;color:#475569;">Customer</td>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;font-size:14px;color:#182230;">{{ $details['customer'] }}</td>
                    </tr>
                    @foreach ($details['fields'] as $field)
                        <tr>
                            <td style="padding:11px 12px;border:1px solid #e7ebf1;background:#f8fafc;font-size:13px;font-weight:700;color:#475569;">{{ $field['label'] }}</td>
                            <td style="padding:11px 12px;border:1px solid #e7ebf1;font-size:14px;color:#182230;">{{ $field['value'] }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;background:#f8fafc;font-size:13px;font-weight:700;color:#475569;">Current status</td>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;font-size:14px;color:#182230;">{{ $details['status'] }}</td>
                    </tr>
                    <tr>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;background:#f8fafc;font-size:13px;font-weight:700;color:#475569;">Submitted</td>
                        <td style="padding:11px 12px;border:1px solid #e7ebf1;font-size:14px;color:#182230;">{{ $details['submitted_at'] }}</td>
                    </tr>
                </table>

                <p style="margin:24px 0 10px;text-align:center;">
                    <a href="{{ $details['review_url'] }}" style="display:inline-block;padding:13px 22px;border-radius:7px;background:#e66a1f;color:#ffffff;text-decoration:none;font-size:14px;font-weight:700;">View Request</a>
                </p>
                <p style="margin:0 0 18px;text-align:center;font-size:12px;line-height:1.5;color:#64748b;word-break:break-all;">{{ $details['review_url'] }}</p>
                <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">Sign in with an authorized admin account to review this request. This email does not grant access to the dashboard.</p>
            </td>
        </tr>
        <tr>
            <td style="padding:17px 28px;border-top:1px solid #e7ebf1;background:#f8fafc;font-size:12px;line-height:1.6;color:#64748b;">
                This is an automated OfferZoneBD notification.@if (empty($details['reply_to'])) Please do not reply to this email.@endif
            </td>
        </tr>
    </table>
</body>
</html>
