# Universitatea de Stat din Moldova

## Course: Securitatea Aplicaţiilor Web și Mobile

Student: `Gausater Eduard` · Group: `I2402(ru)` · Speciality: `Informatica`

### Lab 3 — Stored messages and cross-site scripting (XSS)

I added a public guestbook alongside the account pages. The [message repository](repository/guest.repo.php) stores the name, email address, message and server-generated timestamp in `guest.sqlite`, separate from the account database. It binds the values on insert and lists the newest entries first. After a successful post, the page redirects so refreshing the list does not submit the message again.

The [guestbook form](guestbook.php) trims the fields, rejects empty values and checks the email format. Its server-side limits are 50 bytes for the name, 100 for the email address and 1,000 for the message. These checks do not determine how the browser interprets a saved entry.

**Finding:** I followed the message through both places where the page displays it. When the form is shown again after a validation error, `htmlspecialchars()` escapes the text. In the saved-message table the name, email and timestamp are escaped, but the message body is printed directly into HTML. Stored XSS therefore remains possible in this version.

The fix belongs in the table cell: apply `htmlspecialchars()` with `ENT_QUOTES | ENT_SUBSTITUTE` and UTF-8 there as well. This preserves the original text in SQLite and displays punctuation such as `A & B` literally. I reviewed the rendering code; I did not verify the result in a browser.
