# How often it is right

Measured on 2026-12-31 with version 0.2.1, on copies that were not used to improve it.

| What was measured | Result |
|---|---|
| Planted copies that were found | 96.9 % (93 of 96) |
| Versions that were right, planted copies | 98.9 % (91 of 92) |
| Versions that were right, real copies | 97.9 % (187 of 191) |
| Finds in real projects that were a library | 97.0 % (194 of 200) |

## Planted copies

I took 96 random releases of the 16 libraries and changed them the way real copies are: other line endings, comments and spacing removed, namespaces prefixed with PHP-Scoper, one file changed by hand, or only the main file under another name. Some were left as they are.

A first set of 96 showed mistakes: 81 were found. After fixing the causes, I measured again with a new set. Those are the figures above. For 7 copies libsnag named several releases, the right one among them; they count as right.

## Real projects

I ran it on 120 public projects it had never seen and checked its 200 different finds by hand. 6 were not the library but a class with the same name; they are fixed since. At least 4 versions were wrong. A separate, looser search found no copy that was missed.

## What this doesn't show

- Some real copies have no version written anywhere. There, the comparison with the releases is the only evidence.
- The projects came from a search for these libraries, so they are not a random sample of all PHP projects.
- Whether the holes in the public database are complete for very old versions.
