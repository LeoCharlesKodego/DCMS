# Phase 8 Deployment and Backup Proposal

**Status: The D-007 hosting proposal is superseded; the D-013 backup objectives remain a planning proposal for ONP review.** D-007 is approved as a Windows PC Host installed with the DCMS installer (`DCMS_Network_Install_Setup.md`; D-034 to D-039). No procurement, production configuration, or use with live records is authorized by this file.

## D-007: server and hosting boundary (superseded 2026-11-26)

The earlier Ubuntu Server 26.04.1 LTS and dedicated-server hardware baseline is withdrawn. DCMS is installed on an ordinary Windows PC as either Host or Client. The Host installer bundles PHP, MySQL, and the web server, runs the server components as a Windows service, listens on port 8800 by default, and keeps live data in `DCMS-Data` on an internal local drive. Network binding, firewall, data-location, and client-connection rules are locked in `DCMS_Network_Install_Setup.md` and D-034 to D-039. The deferred decision record is D-007 in `OPEN_DECISIONS.md`.

Actual ONP PC capacity, storage, IP reservation, and physical location still need confirmation from ONP IT before deployment. Plain HTTP on the LAN replaces the earlier TLS baseline for this version; HTTPS is deferred.

## D-013: proposed backup and recovery objectives

| Control | Proposed starting value | Acceptance condition |
|---|---|---|
| Full backup | Nightly encrypted backup of the MySQL database and complete private document storage | Backup manifest captures timestamp, scope, application/schema revision, sizes, and cryptographic hashes; job alerts on failure |
| Incremental recovery | MySQL binary logs archived at least every 15 minutes to a separate failure domain | Confirm logs are complete, encrypted, monitored, and retained alongside the full backup needed to replay them |
| Primary destination | ONP-managed backup appliance/NAS on a separate device and separate administrative credentials from the application server | ONP IT identifies and approves actual appliance, capacity, access control, and network path |
| Secondary copy | Encrypted offline or separately administered copy, updated daily; retain disconnected/immutable copies against ransomware | ONP IT selects medium/site, custody, rotation, and recovery access procedure |
| Retention | Daily recovery sets for 30 days and monthly recovery sets for 12 months | Records authority and DPO/legal review implications; reconcile with approved records policy before live data |
| Proposed RPO | 15 minutes for database transactions; last completed file backup for documents unless a file-level change journal is implemented | Owner accepts the different database/file recovery points and business impact |
| Proposed RTO | 4 hours to restore service after a declared incident, excluding procurement or site-wide outage | Timed isolated restore demonstrates the target with available staff and hardware |
| Restore exercise | Monthly sample restore to isolated environment; quarterly full database plus private-file restore and hash/reconciliation; record corrective actions | Named operator and reviewer sign each exercise; failed exercise blocks go-live |
| Encryption and access | Encrypt in transit and at rest; restrict backup read/restore access to named custodians; store keys separately with tested recovery access | ONP security owner approves key custody, rotation, and two-person emergency access |

This split plan is necessary because the system stores both relational workflow/audit data and private document files; a valid recovery set must reconcile both. MySQL's documentation describes point-in-time recovery as restoring a full backup and replaying subsequent binary logs, and notes that those logs must be retained and locatable. [MySQL point-in-time recovery](https://dev.mysql.com/doc/refman/8.4/en/point-in-time-recovery-binlog.html), [MySQL backup and recovery](https://dev.mysql.com/doc/refman/8.4/en/backup-and-recovery.html)

The proposed values are a starting point only. ONP must select a real destination and failure domain, confirm capacity and owners, approve retention and key custody, and accept the RPO/RTO in light of operating hours and document impact. This proposal does not configure or claim any backup job. D-011 retention of controlled records remains separate from backup-set retention; neither policy authorizes automatic record disposition.

## Go-live evidence checklist

Before 8.7/8.8 can be considered:

1. Confirm the approved D-007/D-034 to D-039 Host setup and the actual PC, IP, and storage details; record the signed D-013 backup decision.
2. Run UAT with named ONP representatives against `PHASE8_UAT_SCENARIOS.md`; record pass/fail, defects, and acceptance.
3. Configure backups only in the approved environment. Attach successful manifests, failure alerts, and timed restore evidence for both database and private files.
4. Complete the migration reconciliation on an isolated MySQL/UAT environment, including approved metadata and source authority decisions; keep unresolved source conflicts blocked.
5. Deliver role-based training and record attendance/completion.
6. Review security, TLS/network controls, access assignments, monitoring, recovery contacts, change/rollback plan, and unresolved defects.
7. Obtain explicit owner go-live approval for the named release, environment, migration/import scope, and maintenance window.
