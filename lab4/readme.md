# Universitatea de Stat din Moldova

## Course: Securitatea Aplicaţiilor Web și Mobile

Student: `Gausater Eduard` · Group: `I2402(ru)` · Speciality: `Informatica`

### Lab 4 — Protecting stored passwords

I traced a password from registration to the SQLite `users` table. The application computes a salted hash, but **the current registration path stores the original password**. Anyone who can read that row or a backup can read the password. The teaching page that classifies stored formats also displays the values themselves; it is unsuitable for real account data.

#### What the database should contain

MD5 and SHA-1 are fast general-purpose hashes. Used without a salt, they give the same result for equal passwords and make guesses cheap to check. Their known collision weaknesses are a separate problem; a collision does not itself reveal a password.

For new accounts the [password helper](helper/password.helper.php) selects Argon2id where available (64 MiB, four passes, two threads), with `PASSWORD_DEFAULT` as the fallback (bcrypt at cost 12 in this lab). PHP generates the salt and stores it with the algorithm and cost in the encoded hash. Two accounts with the same password should therefore have different stored values that both pass `password_verify()`. A long, unique password from a password manager still matters: hashing slows guesses, but it cannot make a predictable password strong.

#### What registration and migration actually write

`hashPassword()` computes `$hash` but returns `$password`. [Registration](auth/signup.php) passes that return value to the repository. The hash comparison demo uses the same helper, so it is not evidence that two independently salted hashes were produced.

The [login helper](helper/auth.helper.php) is intended to upgrade old rows after successful verification. With `ALLOW_LEGACY_PASSWORDS` enabled, it recognises plaintext and unsalted MD5, SHA-1 and SHA-256 values as well as supported modern hashes. It can use the password supplied at login for the upgrade without recovering it from an old digest. But the update calls the same faulty helper and writes plaintext whenever a rehash is requested. There is no bulk migration.

I inspected the supplied SQLite file read-only. Of its two account rows, one has a modern password-hash prefix and the other falls into the helper's `plaintext` category. That count describes this copy only. Returning the computed hash would fix future writes; it would not protect an existing plaintext row until the password is replaced or rehashed. I did not register an account or change the database. Successful migration remains unverified.
