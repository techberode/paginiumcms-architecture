# Same-host mail (IMAP and SMTP) for PaginiumCMS

> **Scope:** production Docker CMS on the **same machine** as Dovecot and the SMTP daemon, when mail ports are reachable only through WireGuard and the edge router does **not** forward them.  
> **Verified:** 2026-11-26 on the webland homelab. Inbox loaded after the TCP **993** redirect. Send worked after the same redirect on the SMTP port from settings (submission **587** unless settings use **465**).  
> **Product rule:** `SiteMailboxGuard` applies to IMAP in `APP_ENV=production`. SMTP has no private-host check; it still dials the public address from settings.

Use this when the admin mail client returns **503** in tens of milliseconds. Inbox checks from the PHP container report `errno 111` (`Connection refused`) for `ssl://<imap-host>:993`. Send returns **503** `Could not send mail.` when the SMTP port on the same public address is not redirected.

---

## 1. What stays in CMS settings

Settings → System → IMAP stays on the **public hostname** of the site mailbox. Do not switch the host to loopback, a LAN address, or a WireGuard address.

| Field | Reference value |
|-------|-----------------|
| Host | `mail.paginiumcms.com` |
| Port | `993` |
| Encryption | `ssl` |

Production (`APP_ENV` other than `development`, `local`, `testing`, `test`) rejects the connection **before TCP** when the host is:

- a raw IP, including `127.0.0.1`,
- `localhost`,
- a name that resolves into a private or reserved range (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`, `127.0.0.0/8`).

The API then returns **422** (`IMAP host is not allowed.`). The PHP container’s `127.0.0.1` is the container itself, so it is also the wrong network namespace for Dovecot on the host.

The container must dial the public name. The host catches that packet and hands it to local Dovecot.

SMTP is Settings → System → **Email / SMTP**, not the IMAP group. The inbox redirect does not cover it. Defaults in the schema are port **587** and encryption **tls** (plain TCP, then STARTTLS). Encryption **ssl** is implicit TLS, usually port **465**. Keep that public hostname as well. A loopback or LAN SMTP host is not required for the guard, and from the container `127.0.0.1` is still the container, not Postfix on the host.

---

## 2. Traffic path

```text
Read    PHP container → mail.paginiumcms.com:993  → REDIRECT → Dovecot :993
Send    PHP container → <smtp host>:587 or :465   → REDIRECT → Postfix on that port
```

Both names on this host resolve toward `212.55.246.53`. The packet never goes to the router. WireGuard clients that already open these ports on the mail server’s tunnel address are unchanged: each rule matches only that public destination and one port. Router forwarding stays off.

Roundcube’s nginx `allow` / `deny` list is the **HTTPS webmail** vhost. It does not control IMAP.

---

## 3. Reference deployment (webland homelab)

| Item | Value |
|------|--------|
| CMS stack | `/var/lib/docker/compose/paginiumcms` |
| Public IMAP name | `mail.paginiumcms.com` → `212.55.246.53` |
| Dovecot | listens on `0.0.0.0:993` and `[::]:993` on this host |
| Production container network | `172.16.50.0/24` (gateway `172.16.50.1`) |
| Demo container network on the same host | `172.30.200.0/24` (gateway `172.30.200.1`) |

Confirm the live subnets before copying the `INPUT` lines. `docker ps -qf name=paginiumcms` matches every stack whose container name contains `paginiumcms`.

```bash
docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}} {{.Gateway}}{{end}}' \
  $(docker ps -qf name=paginiumcms)
```

---

## 4. Procedure

Run every command on the homelab server. Commands that start with `./stack.sh` run inside the CMS stack directory and talk to the PHP container. An `INPUT` allow on its own does not fix the failure: the container still sends the packet to `212.55.246.53`, and the router has nowhere to forward it. `REDIRECT` changes that destination to this host before the packet leaves.

### Step 1 — See the address the container actually dials

The CMS resolves the IMAP hostname inside the container. This print is the address the later redirect must catch.

```bash
cd /var/lib/docker/compose/paginiumcms
./stack.sh exec -T php php -r 'var_export(gethostbynamel("mail.paginiumcms.com")); echo "\n";'
```

On this host the result is `212.55.246.53`. If settings use a different SMTP hostname, repeat the same one-liner with that name. A private address (`10.` / `172.16.` / `192.168.` / `127.`) makes production IMAP return **422** before any socket opens.

### Step 2 — Prove Dovecot answers on this machine

This connects to loopback on the host, not through the router and not from Docker.

```bash
openssl s_client -connect 127.0.0.1:993 -servername mail.paginiumcms.com </dev/null
```

Success is `CONNECTED`, `Verification: OK`, and a line `* OK … Dovecot … ready.` `Connection refused` means nothing is listening on 993 yet. Add no redirect until this succeeds.

The certificate subject on this server is `CN=mail.webland.fun`. PHP still checks the name `mail.paginiumcms.com`. To test that name match, rather than only the chain:

```bash
openssl s_client -connect 127.0.0.1:993 -servername mail.paginiumcms.com \
  -verify_hostname mail.paginiumcms.com </dev/null
```

### Step 3 — Read the Docker networks that must be allowed

After a redirect, the packet arrives from the bridge, not from WireGuard. The firewall must accept that source or the local daemon still refuses it.

```bash
docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}} {{.Gateway}}{{end}}' \
  $(docker ps -qf name=paginiumcms)
```

`docker ps -qf name=paginiumcms` lists every container whose name contains `paginiumcms`, including the demo stack. On this host the gateways were `172.16.50.1` (production, subnet `172.16.50.0/24`) and `172.30.200.1` (demo, subnet `172.30.200.0/24`). Use the subnets you see here in the `INPUT` rules below.

### Step 4 — Redirect IMAP 993 to local Dovecot

`PREROUTING` runs before the host routes the packet toward the router. `-d 212.55.246.53 --dport 993` limits the rule to that public IMAP destination. `REDIRECT --to-ports 993` delivers it to port 993 on the interface where it arrived (the Docker bridge, for example `172.16.50.1`). Dovecot on `0.0.0.0:993` accepts that. The router still has no forward for 993.

The `-C` test avoids a second copy when the command is run again.

```bash
sudo iptables -t nat -C PREROUTING -p tcp -d 212.55.246.53 --dport 993 -j REDIRECT --to-ports 993 \
  || sudo iptables -t nat -A PREROUTING -p tcp -d 212.55.246.53 --dport 993 -j REDIRECT --to-ports 993
```

### Step 5 — Allow the CMS bridges to open local 993

WireGuard-only policy drops 993 from every other interface. The redirected packet is local delivery from the Docker subnet, so it needs an `INPUT` accept. These lines do not open 993 on the public address.

```bash
sudo iptables -C INPUT -p tcp -s 172.16.50.0/24 --dport 993 -j ACCEPT \
  || sudo iptables -I INPUT -p tcp -s 172.16.50.0/24 --dport 993 -j ACCEPT
sudo iptables -C INPUT -p tcp -s 172.30.200.0/24 --dport 993 -j ACCEPT \
  || sudo iptables -I INPUT -p tcp -s 172.30.200.0/24 --dport 993 -j ACCEPT
```

Skip the demo subnet when that stack is not on this host. Replace a subnet when step 3 showed a different one.

Confirm the redirect is stored:

```bash
sudo iptables -t nat -S PREROUTING | grep 993
```

The line must contain `-d 212.55.246.53/32` and `REDIRECT`.

### Step 6 — Retest IMAP the way PHP connects

This is the same `ssl://` client the admin inbox uses, with a 12 second timeout.

```bash
cd /var/lib/docker/compose/paginiumcms
./stack.sh exec -T php php -r '$s=@stream_socket_client("ssl://mail.paginiumcms.com:993",$e,$m,12); echo $s?"OK\n":"FAIL $e $m\n";'
```

| Print | Meaning |
|-------|---------|
| `OK` | Redirect and bridge allow match. Open **Mail** and load folders. |
| `FAIL 111 Connection refused` | Redirect missing, or `INPUT` still drops the bridge subnet. |
| Certificate / peer name error | The certificate on `:993` does not match the IMAP hostname. |

### Step 7 — See which SMTP port this host listens on

Sending does not use port 993. Read **Settings → Email / SMTP** (host, port, encryption) and compare with the listeners:

```bash
ss -lntp | grep -E ':25 |:465|:587'
```

Schema default is port **587**, encryption **tls** (TCP first, then STARTTLS). Encryption **ssl** is implicit TLS, usually **465**.

`REDIRECT` lands on the Docker bridge address, not on `127.0.0.1`. The SMTP daemon must show `0.0.0.0:587` (or `0.0.0.0:465`), or the bridge address. A socket bound only to `127.0.0.1` or only to the WireGuard address still returns connection refused after the redirect. Widen the listen address and keep the router closed. The `INPUT` lines in the next step are the local restriction.

### Step 8 — Redirect the SMTP port from settings

Same shape as IMAP, with the port from settings. This block is submission **587**, which is what this homelab uses. If settings say **465**, replace every `587` with `465`.

```bash
sudo iptables -t nat -C PREROUTING -p tcp -d 212.55.246.53 --dport 587 -j REDIRECT --to-ports 587 \
  || sudo iptables -t nat -A PREROUTING -p tcp -d 212.55.246.53 --dport 587 -j REDIRECT --to-ports 587
sudo iptables -C INPUT -p tcp -s 172.16.50.0/24 --dport 587 -j ACCEPT \
  || sudo iptables -I INPUT -p tcp -s 172.16.50.0/24 --dport 587 -j ACCEPT
sudo iptables -C INPUT -p tcp -s 172.30.200.0/24 --dport 587 -j ACCEPT \
  || sudo iptables -I INPUT -p tcp -s 172.30.200.0/24 --dport 587 -j ACCEPT
```

`SmtpTransport` uses a 15 second timeout. A refused SMTP connection becomes HTTP **503** `Could not send mail.` The JSON body does not include the errno.

### Step 9 — Retest SMTP the way PHP connects

Encryption **tls** opens plain TCP. Encryption **ssl** opens `ssl://`. Run the one that matches settings. Change the hostname if SMTP settings do not use `mail.paginiumcms.com`.

```bash
cd /var/lib/docker/compose/paginiumcms
./stack.sh exec -T php php -r '$s=@stream_socket_client("tcp://mail.paginiumcms.com:587",$e,$m,12); echo $s?"OK\n":"FAIL $e $m\n";'
```

```bash
./stack.sh exec -T php php -r '$s=@stream_socket_client("ssl://mail.paginiumcms.com:465",$e,$m,12); echo $s?"OK\n":"FAIL $e $m\n";'
```

`OK` means the banner socket opened. STARTTLS still checks the certificate against the SMTP hostname. Then send a message from **Mail**.

### Step 10 — Save the rules

`iptables` rules are gone after reboot. Save only after both container tests print `OK`. Saving once after IMAP and again after SMTP is safe. The second save keeps both ports.

```bash
sudo apt install iptables-persistent
sudo netfilter-persistent save
```

Docker on this host is configured through the `iptables` command (nft backend). After the next boot, both redirects and the bridge allows must still be listed:

```bash
sudo iptables -t nat -S PREROUTING | grep -E '993|587|465'
sudo iptables -S INPUT | grep -E '993|587|465'
```

---

## 5. Remove

`-D` deletes one existing rule. The match must be identical to the rule that was added, including the address and port. A missing rule makes `iptables` print an error and leave the others in place. `netfilter-persistent save` writes that result so the next boot does not restore the deleted lines.

```bash
sudo iptables -t nat -D PREROUTING -p tcp -d 212.55.246.53 --dport 993 -j REDIRECT --to-ports 993
sudo iptables -t nat -D PREROUTING -p tcp -d 212.55.246.53 --dport 587 -j REDIRECT --to-ports 587
sudo iptables -D INPUT -p tcp -s 172.16.50.0/24 --dport 993 -j ACCEPT
sudo iptables -D INPUT -p tcp -s 172.30.200.0/24 --dport 993 -j ACCEPT
sudo iptables -D INPUT -p tcp -s 172.16.50.0/24 --dport 587 -j ACCEPT
sudo iptables -D INPUT -p tcp -s 172.30.200.0/24 --dport 587 -j ACCEPT
sudo netfilter-persistent save
```

Drop only the lines that were actually added. For port **465**, repeat the same `-D` shape with `465`.

---

## 6. Limits

- **Development** `APP_ENV` skips the IMAP private-host check. Production does not. A hostname that works in demo because it resolves to a LAN address still fails IMAP in production.
- Opening 993, 587, or 465 on the edge router is a different design. This solution keeps those ports on WireGuard and on the local Docker bridges of this host.
