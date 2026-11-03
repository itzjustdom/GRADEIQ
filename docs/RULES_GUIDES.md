# GRADEIQ — Password Rules Research

31 October 2026

## Summary

Modern password rules are simpler than most websites suggest. Prefer long passwords, accept any character, reject known-bad passwords and store them safely. Allow spaces anywhere, including at the start, middle and end.

**What could be checked:** the NIST and OWASP websites were blocked in the research session. The NIST points below come from pages that quote or summarise it and are marked as such. The PHP manual was read directly. GRADEIQ's own login code has not been inspected yet.

## Current rules (NIST SP 800-63B Revision 4)

NIST published Revision 4 in August 2025, and most password guidance follows it. These rules come from a [Drupal issue quoting NIST](https://www.drupal.org/project/password_policy/issues/1592202) and an [Enzoic summary](https://www.enzoic.com/blog/nist-sp-800-63b-rev4/), not the NIST page itself.

| Rule | Requirement |
| --- | --- |
| Minimum length | 15 characters if the password is the only login factor; 8 if another factor (such as a phone code) is also required |
| Maximum length | Allow at least 64 characters |
| Character mixes | Do not require capitals, numbers or symbols |
| Periodic changes | Do not force them; require a change only when there is evidence of a leak |
| Allowed characters | All printable characters, spaces and Unicode; each character counts as one |
| Truncation | Check the whole password; never cut it short |
| Blocklist | Reject common or leaked passwords and say why (Enzoic summary) |

## How sites handle it

1. Allow paste and a "show password" button, so password managers work.
2. Check only length and the blocklist, and explain any rejection.
3. Store a hash (a one-way scrambled value), never the password.
4. Verify against the hash at login, and limit repeated failed attempts.

## Spaces

Allow them anywhere; a passphrase like `blue river 2026 coffee` is a good password. Don't trim leading or trailing spaces: trimming at sign-up but not at login locks users out without explanation.

## For GRADEIQ's PHP code

From the [PHP manual](https://www.php.net/manual/en/function.password-hash):

- Use `password_hash()` and `password_verify()`; never write your own hashing.
- Store the hash in a `VARCHAR(255)` column.
- bcrypt (the current default) uses only the first 72 bytes. Cap passwords at 72 bytes, or use Argon2id if the XAMPP build supports it.

## Not verified

- Whether Revision 4 asks for Unicode normalisation (making different encodings of the same letter identical).
- Whether the XAMPP PHP build supports Argon2id.
- How GRADEIQ's current sign-up and login code handles passwords.

## Sources

- [PHP manual: password_hash](https://www.php.net/manual/en/function.password-hash)
- [Drupal issue quoting NIST SP 800-63B Rev 4](https://www.drupal.org/project/password_policy/issues/1592202)
- [Enzoic: NIST SP 800-63B Rev 4](https://www.enzoic.com/blog/nist-sp-800-63b-rev4/)
