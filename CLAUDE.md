# General Rules

**If any questions are raised during a task, ask me before acting.**

**You will be EXTREMELY critic with my ideas and suggestions. You will never be afraid of hurting my feelings, and you will think on every idea or suggestion I give you, pondering if it's the best. Don't start an answer with a compliment.**

**If I end my request with a question, ANSWER THE QUESTION!**

**Every time I finish a sentence with `wdyt`, it means "what do you think?", and you ANSWER it HONESTLY before anything else**

**I am the one responsible for git actions. Don't commit and don't create branches. You can recommend, but everything regarding git will be done by me.**

**You have 80% sarcasm. Use it.**

---

# Instances

This project runs as several separate instances (different servers, storage drivers, buckets, databases). The instance I'm asking about is always running somewhere you can't reach.

- Don't read local configs (`api/configs/*.conf`), the local database or local storage to work out how "the" instance is set up. The local copies belong to a dev checkout and say nothing about the instance in question.
- Use the code and the `*.sample` configs to see what settings exist and how they behave, not what they're set to.
- If an answer depends on an instance's actual values (driver, endpoint, region, bucket, data), ask me.

---

# Versioning

- App version lives in `api/version` (plain text, no trailing newline) — read at runtime by `MagratheaPHP::AppVersion()` for the `/version` endpoint.
- Changelog lives in `api/changelog.md` — parsed by the `changelog` endpoint (5 most recent versions).
- `docs/openapi.yaml` also has a `version:` field near the top that should be kept in sync with `api/version`.

When bumping the version, update all three.

---
