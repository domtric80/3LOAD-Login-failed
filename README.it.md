# 3LOAD Login failed

[English](README.md) | **Italiano**

Un solo file PHP che scrive ogni login fallito di WordPress nell'error log del web server, con l'indirizzo IP dell'attaccante, così che fail2ban, un parser grok o un SIEM possano intervenire.

Rilasciato da [3Load](https://3load.com) e [Cyberwarriors](https://cyberwarriors.it) per aiutare anche gli altri a fermare gli attaccanti.

## Perché

WordPress non registra i login falliti e una password errata di norma restituisce HTTP 200, quindi un attacco a forza bruta è difficile da riconoscere nel log degli accessi. Questo file aggiunge una riga chiara per ogni tentativo fallito:

```
[Wed Dec 23 10:15:42.417485 2026] [proxy_fcgi:error] [pid 1234:tid 5678] [client 203.0.113.10:50840] AH01071: Got error 'PHP message: 3load-wp: Login failed. [channel "wp-login"] [user "admin"] [hostname "www.example.com"] [uri "/wp-login.php"]'
```

I campi hanno la stessa forma `[chiave "valore"]` di ModSecurity.

| Campo | Significato |
| --- | --- |
| `client` | indirizzo IP, aggiunto dal web server |
| `channel` | `wp-login`, `xmlrpc`, `rest` oppure `other` |
| `user` | nome utente provato (massimo 60 caratteri) |
| `hostname` | dominio preso dalle impostazioni di WordPress, non dalla richiesta |
| `uri` | script che ha gestito la richiesta |

Se un plugin di sicurezza ha rinominato la pagina di login, `uri` di solito è `/index.php`. In quel caso filtra su `channel`.

## Cosa non fa

- Non blocca nessuno. Scrive la riga nel log, e a bloccare è uno strumento come fail2ban.
- Non modifica il sito, il database o il login, e non crea file.
- Non registra mai le password.

## Installazione

Scarica `3load-login-log.php` dall'[ultima release](https://github.com/domtric80/3LOAD-Login-failed/releases/latest) e copialo in `wp-content/mu-plugins/` (crea la cartella se manca). WordPress lo carica da solo, senza nulla da attivare. Per toglierlo basta cancellare il file.

Poi prova ad accedere con una password sbagliata e cerca la riga:

```
grep '3load-wp: Login failed' /var/log/apache2/error.log
```

Il percorso del log dipende dal server, e un sito può avere un error log proprio.

## Bloccare gli attaccanti con fail2ban

In [`examples/fail2ban`](examples/fail2ban) trovi un filtro e una jail per Apache:

```
cp examples/fail2ban/3load-wp.filter.conf /etc/fail2ban/filter.d/3load-wp.conf
cp examples/fail2ban/3load-wp.jail.conf   /etc/fail2ban/jail.d/3load-wp.conf
```

Imposta `logpath` e aggiungi i tuoi indirizzi a `ignoreip`, poi fai una prova prima di ricaricare:

```
fail2ban-regex /var/log/apache2/error.log /etc/fail2ban/filter.d/3load-wp.conf
fail2ban-client reload
```

## Pattern grok

```
\[client %{IP:clientip}(?::%{INT:clientport})?\] .*3load-wp: Login failed\. \[channel "%{DATA:channel}"\] \[user "%{DATA:user}"\] \[hostname "%{DATA:hostname}"\] \[uri "%{DATA:uri}"\]
```

`INT` è voluto: alcune configurazioni scrivono `0` come porta del client, e `POSINT` lo rifiuta.

## Da sapere

- **PHP-FPM:** `fastcgi.logging` deve essere attivo (lo è di default in PHP), altrimenti la riga non arriva al web server.
- **Proxy o CDN:** il web server deve ripristinare l'IP reale del visitatore (per esempio con `mod_remoteip`). Altrimenti nel log finisce il proxy, e rischi di bloccare quello.
- **Tentativi fermati prima:** se XML-RPC è disattivato, o un firewall ferma la richiesta prima che WordPress controlli la password, non viene scritta nessuna riga.
- **Password per applicazioni:** i login falliti alla REST API con una password per applicazioni non attivano l'hook di WordPress usato qui.
- **Privacy:** il log contiene indirizzi IP e i nomi utente digitati. Trattalo come dato personale.
- **Righe falsificate:** virgolette, parentesi quadre, backslash e caratteri non stampabili nel nome utente diventano `?`, così nessuno può falsificare un campo o una riga.

## Compatibilità

Il codice usa la sintassi di PHP 5.2 per funzionare anche sui siti vecchi. Provato dietro Apache 2.4 con:

| WordPress | PHP |
| --- | --- |
| 3.3.1 | 5.2 |
| 4.9.26 | 5.6, 7.4 |
| 6.2.16 | 7.4 |
| 7.1.5, 7.2 | 8.5 |

Il filtro fail2ban è stato provato con fail2ban 1.0.2 su Apache 2.4, sia con PHP-FPM sia con mod_php. Nginx non è stato provato, e il suo formato di log richiede un filtro diverso.

## Chi siamo

- **[3Load](https://3load.com)**: hosting e cloud italiano per piccole imprese, con protezioni di sicurezza incluse in ogni piano e strumenti DNS gratuiti.
- **[Cyberwarriors](https://cyberwarriors.it)**: formazione e consulenza di cybersicurezza per aziende.

Powered by [SoloSoluzioni](https://solosoluzioni.it).

## Licenza

[GPL-3.0](LICENSE). Fornito senza garanzia: provalo prima su un sito di test.
