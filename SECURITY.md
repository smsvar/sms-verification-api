# Security

## Reporting a vulnerability

Please report security issues privately by email to **info@smsvar.com** with "Security" in the subject.
Do not open a public issue for a vulnerability.

Include what you found, how to reproduce it and what an attacker could do with it.
We reply as soon as we can and let you know when it is fixed.

## Protecting your API key

- Anyone who has your API key can buy numbers with your balance.
- Keep the key in an environment variable or a secret store, never in code you commit.
- The key is part of the request URL, so keep it out of logs and error reports.
- If the key leaks, reset it on the Profile page of the panel; the old key stops working at once.
