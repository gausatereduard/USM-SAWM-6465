# Universitatea de Stat din Moldova

## Course: Securitatea Aplicaţiilor Web și Mobile

Student: `Gausater Eduard` · Group: `I2402(ru)` · Speciality: `Informatica`

### Lab 2 — SQL injection in registration and login

I compared two sets of PHP forms that use the same SQLite `users` table. Both lead to the same restricted page after login, but they make different decisions about which account to trust.

| | Teaching example | Parameterised version |
|---|---|---|
| Account lookup | Form input becomes part of the SQL. The result cannot establish that the visitor knows the account password. | The [user repository](repository/user.repo.php) looks up the username with a bound parameter. PHP then checks the password with `password_verify()`. |
| Registration | The query mixes submitted values with SQL, so it cannot reliably enforce the default role. It also stores the password as plain text. | The server assigns the `user` role, hashes the password with `password_hash()` and binds the values in the insert. |

The [login form](secure/login.php) also limits usernames to 3–20 letters, digits or underscores. This rule defines a valid account name; binding the parameter is what keeps that name separate from SQL. After a successful check, the application regenerates the session ID and records the user ID and role.

I traced both paths in the source. Despite sharing a `password_hash` column, the forms expect different password formats: a plaintext row from the teaching example cannot authenticate through the parameterised version. The restricted page also displays the stored value; it should omit that field. I did not run a browser test for this review.
