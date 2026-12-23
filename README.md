# 3LOAD Login failed

**English** | [Italiano](README.it.md)

A single PHP file that writes every failed WordPress login to your web server's error log, with the attacker's IP address, so that fail2ban, a grok parser or a SIEM can act on it.

Released by [3Load](https://3load.com) and [Cyberwarriors](https://cyberwarriors.it) to help others stop attackers too.

## Why

WordPress does not log failed logins, and a wrong password normally returns HTTP 200, so a brute-force attack is hard to spot in the access log. This file adds one clear line per failed attempt:

```
[Wed Dec 23 10:15:42.417485 2026] [proxy_fcgi:error] [pid 1234:tid 5678] [client 203.0.113.10:50840] AH01071: Got error 'PHP message: 3load-wp: Login failed. [channel "wp-login"] [user "admin"] [hostname "www.example.com"] [uri "/wp-login.php"]'
```

The fields use the same `[key "value"]` form as ModSecurity.

| Field | Meaning |
| --- | --- |
| `client` | IP address, added by the web server |
| `channel` | `wp-login`, `xmlrpc`, `rest` or `other` |
| `user` | username that was tried (max 60 characters) |
| `hostname` | domain from the WordPress settings, not from the request |
| `uri` | script that handled the request |

If the login page has been renamed by a security plugin, `uri` is usually `/index.php`. Filter on `channel` instead.

## What it does not do

- It does not block anyone. It writes the log line, and a tool such as fail2ban does the blocking.
- It does not change the site, the database or the login, and it creates no files.
- It never logs passwords.

## Install

Download `3load-login-log.php` from the [latest release](https://github.com/domtric80/3LOAD-Login-failed/releases/latest) and copy it to `wp-content/mu-plugins/` (create the folder if it is missing). WordPress loads it automatically, with nothing to activate. To remove it, delete the file.

Then try to log in with a wrong password and look for the line:

```
grep '3load-wp: Login failed' /var/log/apache2/error.log
```

The log path depends on your server, and a site may have its own error log.

## Block attackers with fail2ban

[`examples/fail2ban`](examples/fail2ban) has a filter and a jail for Apache:

```
cp examples/fail2ban/3load-wp.filter.conf /etc/fail2ban/filter.d/3load-wp.conf
cp examples/fail2ban/3load-wp.jail.conf   /etc/fail2ban/jail.d/3load-wp.conf
```

Set `logpath` and add your own addresses to `ignoreip`, then test before you reload:

```
fail2ban-regex /var/log/apache2/error.log /etc/fail2ban/filter.d/3load-wp.conf
fail2ban-client reload
```

## Grok pattern

```
\[client %{IP:clientip}(?::%{INT:clientport})?\] .*3load-wp: Login failed\. \[channel "%{DATA:channel}"\] \[user "%{DATA:user}"\] \[hostname "%{DATA:hostname}"\] \[uri "%{DATA:uri}"\]
```

`INT` is deliberate: some setups log the client port as `0`, which `POSINT` rejects.

## Good to know

- **PHP-FPM:** `fastcgi.logging` must be on (the PHP default), or the line never reaches the web server.
- **Proxy or CDN:** the web server must be set up to restore the real visitor IP (for example with `mod_remoteip`). Otherwise you will log, and could ban, the proxy itself.
- **Attempts blocked earlier:** if XML-RPC is disabled, or a firewall stops the request before WordPress checks the password, no line is written.
- **Application passwords:** failed REST API logins with an application password do not trigger the WordPress hook used here.
- **Privacy:** the log contains IP addresses and the usernames that were typed. Treat it as personal data.
- **Forged entries:** quotes, brackets, backslashes and non-printable characters in the username become `?`, so nobody can fake a field or a line.

## Compatibility

The code uses PHP 5.2 syntax so that it also runs on old sites. Tested behind Apache 2.4 with:

| WordPress | PHP |
| --- | --- |
| 3.3.1 | 5.2 |
| 4.9.26 | 5.6, 7.4 |
| 6.2.16 | 7.4 |
| 7.1.5, 7.2 | 8.5 |

The fail2ban filter was tested with fail2ban 1.0.2 on Apache 2.4, with both PHP-FPM and mod_php. Nginx has not been tested, and its log format needs a different filter.

## Who we are

- **[3Load](https://3load.com)**: Italian hosting and cloud for small businesses, with security protections included in every plan and free DNS tools.
- **[Cyberwarriors](https://cyberwarriors.it)**: cybersecurity training and consulting for companies.

Powered by [SoloSoluzioni](https://solosoluzioni.it).

## License

[GPL-3.0](LICENSE). Provided without warranty: try it on a test site first.
