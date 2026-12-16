Changelog
=========

1.8.0 (Unreleased)
------------------
- Enh: Only the Keycloak auth client updates the Keycloak-managed attributes on sign in; other allowed auth clients only authenticate (HumHub 1.19.4+, humhub/humhub#8673)
- Enh: Add an option to synchronize the users with Keycloak (`syncUsers`): every hour, HumHub accounts are created for new Keycloak users (without admin approval), updated (first name, last name and, depending on the settings, username and email), and deactivated if disabled or removed on Keycloak; also available as the console command `php yii auth-keycloak/sync-users` (and `auth-keycloak/list-users`)
- Enh: Add an option for a read-only Keycloak API user (`apiReadOnly`): settings requiring write access to Keycloak are disabled
- Enh: Add an option to access the Keycloak API with the service account of the client (`apiAuthMethod`, "client_credentials" grant) instead of an admin user, so that "Direct access grants" can stay disabled on the client (the "Keycloak API client ID" is only used with an admin user)
- Enh: When creating a user from Keycloak, an already taken username gets a numeric suffix instead of failing
- Enh: Add an attribute mapping setting (`attributeMapping`, one `humhub-profile-field=keycloak-attribute` per line): mapped profile fields are filled on account creation, updated on each sign in and by the users sync, and read-only on HumHub
- Chg: The "Username mapper" setting is replaced by a `username=<claim>` line of the attribute mapping (default: `sub`); existing settings are migrated
- Enh: Groups sync supports HumHub subgroups (synced with the first level of Keycloak subgroups), and groups moved to another parent on HumHub or Keycloak
- Fix: Groups deleted on Keycloak were never deleted on HumHub; the administrators group and protected groups are now only unlinked from Keycloak
- Fix: On the first groups sync, the members of the HumHub groups newly linked or created on Keycloak were not added to Keycloak
- Fix: Adding a member to a HumHub group not linked to Keycloak sent an invalid request instead of linking or creating the Keycloak group
- Fix: Several HumHub groups with the same name could be linked to the same Keycloak group
- Chg: The "Synchronize groups and their members" setting is renamed "Groups sync"
- Enh: Add the console command `php yii auth-keycloak/show-user <user>` displaying all the attributes of a Keycloak user and the resulting HumHub attributes
- Fix: The "change password" page was accessible by URL when the option was disabled
- Enh: Add an option to always sign in with Keycloak (`forceKeycloakAuth`): the login page and the invite links redirect to Keycloak; the HumHub login form remains available with `?noKeycloak=1`
- Enh: Add Codeception tests running against a Keycloak Docker container (GitHub workflows for HumHub master and develop)
- Enh: Requests to the Keycloak API from the console (users and groups sync, console commands) use a longer timeout (`apiSyncTimeout` module property, default: 10 minutes), as listing the users can exceed the 10 seconds of `apiTimeout`
- Enh: The users sync logs the skipped and failed Keycloak users (ID, username, first and last name) with the reason
- Chg: The groups sync creates on HumHub only the Keycloak groups having members with a HumHub account (or a subgroup having such members); the created groups are hidden in the directory and not selectable at registration
- Enh: The number of HumHub users of the Keycloak user source (by status) is displayed in the module settings and by the `sync-users` console command (with the number of Keycloak users, the duration and a progress bar)
- Fix: The users sync stopped listing the Keycloak users at the first page having less than 100 users, which Keycloak may return before the last page with a user federation (e.g. LDAP): pages are now requested up to the number of users of the realm
- Enh: The Keycloak users are listed by pages of 500 users instead of 100 (`usersListPageSize` module property), as Keycloak may skip users at the page boundaries with a user federation
- Enh: The users sync compares the listed Keycloak users with the number of users of the realm and lists them again (up to 3 times, merging the lists) if some are missing, as Keycloak may return an incomplete list with a user federation (e.g. LDAP); if the list remains incomplete, no HumHub user is deactivated
- Fix: The groups sync retrieved the members of all the Keycloak groups before creating any group: with many groups and a slow Keycloak, no group was created; the members are now retrieved while creating the groups
- Fix: With a user federation (e.g. LDAP), the members of a Keycloak group could be incompletely retrieved (and then removed from the HumHub group), as Keycloak may return a page having less than the maximum results before the last one
- Enh: Add the console command `php yii auth-keycloak/sync-groups` running the groups sync and displaying its progress, the duration and the created, linked and not created groups
- Fix: The groups sync failed with an uncaught exception when the members of a Keycloak group could not be retrieved (e.g. timeout)
- Fix: The `show-user` console command did not find users by a Keycloak ID that is not a UUID (e.g. users of a user federation without import)
- Enh: Add an option to adopt existing users with the users sync (`adoptExistingUsers`, for migrations): HumHub accounts of other user sources (e.g. local or LDAP) linked to an enabled Keycloak user, or having its email, are assigned to the Keycloak user source and updated from Keycloak; "only safe matches" uses only verified emails, adopts system administrators only if already linked to Keycloak and skips deactivated accounts, "Keycloak is trusted" also uses unverified emails, adopts system administrators by email and enables deactivated accounts
- Fix: When Keycloak returned an invalid JSON response while listing users, groups or group members (e.g. truncated because Keycloak failed while sending it), the page was silently counted as one item without ID; the list now fails with an error logging the error Keycloak appended to the response (e.g. "Cannot parse the JSON" when the user federation fails), or else the JSON error and the end of the response
- Fix: With a user federation (e.g. LDAP or Active Directory), Keycloak could fail while sending a users page going beyond the number of users of the realm (HTTP 200 response ending with "Cannot parse the JSON"), so that the users sync only retrieved the first pages: the last page is now limited to the number of users, and the users beyond it (e.g. of a user federation without import) are requested separately

1.7.1 (December 2, 2026)
------------------------
- Fix: A new password refused by Keycloak's password policy (account settings page) was logged as an error when Keycloak's messages were not in English

1.7.0 (December 1, 2026)
------------------------
- Fix: The "Use the email sent by Keycloak only if it is verified on Keycloak" setting is now enabled by default, as an unverified email could be used to sign in to an existing HumHub account with the same email. Already configured installs keep their current behaviour (the previous value is stored by a migration)

1.6.8 (November 30, 2026)
--------------------
- Fix: Recent Keycloak versions refused the API requests (HTTP 401), because the API token was requested with the sign-in client, which does not have the `kc-admin-api` client scope. The API token is now requested with Keycloak's `admin-cli` client by default, which can be changed with the new "Keycloak API client ID" setting

1.6.7 (November 30, 2026)
--------------------
- Fix: The Keycloak API was considered connected (also on the module configuration page) when Keycloak refused the realm request, e.g. with HTTP 401
- Enh: Keycloak API error logs include the HTTP status, the request method and path, and Keycloak's reason for an authentication error (`WWW-Authenticate` header)

1.6.6 (November 25, 2026)
------------------
**Security fix – please update.** With versions 1.6.0 to 1.6.5 (HumHub 1.19), a user signing in with Keycloak for the first time could land in another user's account, at each sign-in. This happened when their Keycloak user ID started with digits (e.g. `8c08488d-…`) and the HumHub account with that number as ID (here `8`) was a Keycloak account. If the "update email / username from Keycloak" options were enabled, the email or username of that account was replaced by the new user's.

Accounts already affected are not repaired by the update, because the database does not record these sign-ins. To find them:
- In the Keycloak admin console, list the users whose ID starts with a digit from 1 to 9, or with zeros followed by such a digit. Those who have a session or a sign-in event for the HumHub client, but no row in the HumHub `user_auth` table with `source = 'Keycloak'` and their ID as `source_id`, were signed in to the account whose ID is that leading number.
- In HumHub, compare the email and username of each Keycloak account with the Keycloak user stored as `source_id` in `user_auth`: a difference points to an affected account. Also check the accounts linked to several Keycloak users: `SELECT user_id FROM user_auth WHERE source = 'Keycloak' GROUP BY user_id HAVING COUNT(*) > 1`.

For each affected account, restore its email and username, remove the `user_auth` rows that are not its own, and review what was read or posted meanwhile. After the update, the other user gets an account of their own at the next sign-in (once the email of the affected account is restored).

- Enh: The back-channel logout looks the session up through an index on the Keycloak session ID instead of scanning the authentication table
- Enh: The groups full sync no longer loads every Keycloak user and every group member as full records; it works on ids only
- Fix: Reviewed French, German, Spanish, Portuguese, Brazilian Portuguese, Italian and Dutch translations (wrong meanings, HumHub terminology, consistent wording and form of address); Traditional Chinese is now actually in Traditional Chinese and Norwegian Nynorsk in Nynorsk (they were copies of Simplified Chinese and Bokmål)
- Enh: Automated code refactoring for HumHub 1.19 using Rector
- Fix: Security: a new Keycloak user could be signed in to another user's account (see above). The user source ID is now `keycloak_source` instead of `Keycloak` (existing users are migrated), and an account already linked to another Keycloak user is no longer linked by email

1.6.5 (October 21, 2026)
------------------
- Fix: Update `guzzlehttp/guzzle`, `guzzlehttp/psr7`, `guzzlehttp/guzzle-services` and `symfony/process` dependencies to fix security vulnerabilities

1.6.4 (October 5, 2026)
------------------
- Enh: Add an option to deactivate the user's account on Keycloak when the user is deleted on HumHub
- Enh: Add an option to ignore the email sent by Keycloak if it is not verified on Keycloak
- Enh: Add a timeout to the Keycloak API requests (configurable with the `apiTimeout` and `apiConnectTimeout` module properties)
- Fix: Keycloak to HumHub groups sync on login never worked (Keycloak group IDs were cast to integers)
- Fix: Do not link a Keycloak user to an existing HumHub account having the same username, as Keycloak users may be able to choose any username
- Fix: Groups full sync removed all members of a HumHub group when the Keycloak API failed to return the group members

1.6.3 (October 5, 2026)
-----------------------
- Enh: Add a hint to the "change password" configuration option

1.6.2 (October 5, 2026)
-----------------------
- Fix: Minor cleanup of model validation rules.

1.6.1 (September 3, 2026))
--------------------
- Fix: Do not bundle `web-token/jwt-library`: HumHub core requires it (^4.1) for `yii\authclient\OpenIdConnect` ID token validation, and the bundled 3.x copy could shadow it mid-validation
- Fix: The client secret and the Keycloak API admin password are no longer echoed into the configuration form once saved, so they cannot be revealed or copied by another admin; the form keeps the stored values when the fields are left unchanged

1.6.0 (July 16, 2026)
--------------------
- Enh: Compatibility with HumHub 1.19 user/auth refactor (humhub/humhub#TBD)
- Enh: Register `KeycloakUserSource` — Keycloak users are now properly owned by this module (`user.user_source = 'Keycloak'`), replacing the pre-1.19 `PrimaryClient` semantic. Locked profile attributes follow the existing `updateHumhubEmailFromBrokerEmail` / `updateHumhubUsernameFromBrokerUsername` settings. Opt out via `Module::$provideUserSource = false`.
- Enh: One-time migration backfills `user_source = 'Keycloak'` for every existing user with a Keycloak `user_auth` row (core's 1.19 migration only backfills LDAP).
- Chg: Drop `PrimaryClient` marker on `Keycloak` auth client (interface is now an empty marker in core)
- Chg: Drop legacy `user.auth_mode` lookups — the column is removed in core 1.19. Auth record recovery on first login now relies solely on the missing `user_auth` row + the current OAuth session.
- Chg: Minimum HumHub version is now 1.19

1.5.3 (May 6, 2026)
--------------------
- Fix #32: Error with account reconciliation when same email

1.5.2 (April 26, 2026)
--------------------
- Fix #33: Create user_auth record on first login for new Keycloak users (thanks @hochleitner)

1.5.1 (January 15, 2025)
--------------------
- Enh #29: Add `email` scope to Keycloak API configuration (thanks @saeltz)

1.5.0 (August 31, 2025)
--------------------
- Enh: Migration to Bootstrap 5 for HumHub 1.18
- Enh: Use new `ControllerHelper::isActivePath` & `$module?->isEnabled`

1.4.4 (June 7, 2025)
--------------------
- Chg Minimal HumHub version is now 1.17
- Enh: Upgrade `mohammad-waleed/keycloak-admin-client` (v0.37.0 => v0.38.0)
- Enh: Replace abandoned `web-token/jwt-key-mgmt` library with `web-token/jwt-library` v3.4.8

1.4.3 (January 23, 2025)
--------------------
- Chg: Repository URL from https://github.com/cuzy-app/humhub-modules-auth-keycloak to https://github.com/cuzy-app/auth-keycloak
- Enh: Use safe methods in migrations
- Enh: Add GitHub HumHub PHP workflows (tests & CS fixer)

1.4.2 (Feb 19, 2024)
--------------------
- Enh: Added the new `requirements.php` file (https://github.com/humhub/humhub/issues/6831)
- Chg: Require PHP 8.1 or later
- Fix: Added PHP extensions requirements: `MBString`, `JSON` and `BCMath` or `GMP`

1.4.1 (Jan 18, 2024)
--------------------
- Fix: API communication error with Keycloak 23: `cURL error 25: Chunky upload is not supported by HTTP 1.0`
- Chg: Updated library `mohammad-waleed/keycloak-admin-client` from 0.34 to 0.37

1.4.0 (Jan 16, 2024)
--------------------
- Chg: Require PHP 8.0 or later
- Enh: OpenID Connect instead of Oauth 2 protocol
- Enh: Added Back channel feature (see README and module configuration)
- Fix: PDOException: SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'search.update.xxxxxxxxxxxxx' for key 'queue_exclusive.PRIMARY' i

1.3.1 (May 10, 2023)
--------------------
- Fix: On module install and uninstall, check if `keycloak_id` exists or not in the `group` table in case of previous improper install or uninstall
- Chg: Removed instructions about client scopes and mappers (useless with recent Keycloak versions)
- Chg: Default username mapper changed from `preferred_username` to `sub` (for new Keycloak installations)

1.3.0 (April 6, 2023)
--------------------
- Chg: Minimum HumHub version is now 1.14.0
- Chg: Removed auto-login feature
- Enh: Sync Keycloak user's attributes (groups, email and username) to HumHub on login (in addition to syncing on HumHub change)
- Enh: Compatibility with this new feature: Invitation by link: when registering within an SSO, the email should only be requested on the service provider (https://github.com/humhub/humhub/issues/6164)
- Enh: Username and email sync to Keycloak is now done by cron job
- Fix: Updated translations

1.2.4 (February 25, 2023)
--------------------
- Fix: Don't add to group a user that is not active
- Fix: PHP 8.1 warning in the module settings if empty values

1.2.3 (February 20, 2023)
--------------------
- Fix: For some users, the corresponding user ID on Keycloak was not saved in `user_auth` table, which prevents group sync from working.

1.2.2 (January 4, 2023)
--------------------
- Chg: If the realm is not "master" and the Keycloak API is configured, you need to move the admin user from the "master" to the realm where the client is configured. See hints of the "Keycloak API admin username" field.
- Fix #7: Naming issue in translations (thanks @francoisauclair911)

1.2.1 (December 29, 2022)
--------------------
- Enh: Added error log if API connection fails
- Chg: Connection to the API is now done with the "openid" scope, which solves connection issues on some Keycloak instances
- Enh: Added $apiVerifySsl boolean attribute in the Module class: when connecting to Keycloak API, check if SSL certificate is valid
- Enh: [keycloak-admin-client library](https://github.com/MohammadWaleed/keycloak-admin-client) updated to the latest version (0.34.0)

1.2.0 (December 16, 2022)
--------------------
- Fix: Added compatibility with Keycloak version 20+
- Enh: In the module settings, updated procedure to configure Keycloak client for Keycloak version >= 20
- Fix: Account edition page crashed if the authentification to Keycloak API failed
- Enh: Added a message in the module settings to inform if the authentification to Keycloak API succeeded or not

1.1.5 (December 12, 2022)
--------------------
- Enh: Added new setting checkbox: "In admin, hide password fields in edit user form"

1.1.4 (November 26, 2022)
--------------------
- Enh: `User::auth_mode` is set to `Keycloak` after login. Avoids showing the "Change Password" tab in the user account when logged in with Keycloak
- Chg: Minimum HumHub version to 1.12

1.1.3 (October 16, 2022)
--------------------
- Fix: Don't try to sync groups if API username and password are not defined in the settings

1.1.2 (June 29, 2022)
--------------------
- Enh: Possibility to sync username from HumHub to Keycloak, and reverse
- Enh: Some texts in the module's settings

1.1.1 (May 30, 2022)
--------------------
- Fix: Removing Keycloak session optimization on HumHub logout

1.1.0 (May 5, 2022)
--------------------
- Enh: Possibility to add a page in account settings allowing users to change their Keycloak password
- Enh: If the username sent by Keycloak is the user's email, it is replaced by a username auto-generated from the first and last name (CamelCase formatted)
- Enh: If a user is invited by email to a space, he is now redirected to the space at the end of the registration process. If legal module is enabled, needs https://github.com/humhub-contrib/legal/pull/49/files
- Fix: On the registration form, if the username field is hidden (in the module's settings) but has an error (e.g. already been taken), it is still displayed.

1.0.2 (April 8, 2022)
--------------------
- Fix: Error message after account creation if invited by email to a space
- Enh: Better errors handling on Keycloak API requests

1.0.1 (March 18, 2022)
--------------------
- Fix: API synchronization is now working on old Keycloak instances

1.0.0 (March 17, 2022)
--------------------
- Enh: Added groups synchronization (see README)
- Cnh: Settings page refactoring
- Chg: Minimum HumHub version is now 1.9

If updating from a previous version:
- If, on your previous version, you have "Attribute to match user tables with `email` or `id`" defined to `email`, as this version now uses only `id` attribute, you might have some users that cannot login anymore to HumHub if their email is different on HumHub and Keycloak. You should update their email on Keycloak to match.
- If updating without the marketplace, proceed to database migration: "Administration" -> "Information" -> "Database"

0.4.2 (March 14, 2022)
--------------------
- Chg: Compatibility with Keycloak 17+ as it has removed the default `auth/` in the base URL
- Chg: `mohammad-waleed/keycloak-admin-client` library updated to version 0.30
- Fix: If the API realm wasn't "master" it was not possible to use it as it is not possible to create an admin user in another realm than master
- Enh: Better explanations in the settings

0.4.1 (August 17, 2021)
--------------------
- Fix: In the settings form, autologin checkbox was not saved

0.4 (July 25, 2021)
--------------------
- Enh #2: Admin Settings Interface (thanks @ArchBlood)

0.3 (June 2, 2021)
--------------------
- Chg: Module renamed (uninstall old module, install new one and change module name in config/common.php)

0.2.1 (May, 21, 2021)
--------------------
- Fix: if invited (to a space or via admin -> users), do not hide username field as registration if not done with SSO

0.2 (April, 8, 2021)
--------------------
- Enh: Added auto login if new user is invited to space by email
- Enh: Added `hideRegistrationUsernameField` param in Keycloak client
- Enh: Added `removeKeycloakSessionsAfterLogout` param in Keycloak client

0.1 (January, 5, 2021)
--------------------
- Enh: Initial commit
