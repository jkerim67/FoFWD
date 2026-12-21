# AI Usage Log

## Milestone 1
AI tools used: GitHub Copilot was used for repository structure and documentation.

Example of poor AI output: an initial folder proposal placed views in the public directory and mixed backend concerns. It was detected during structure review and corrected to separate frontend views and backend folders.

Example of poor AI output: an initial README used a mixed-language structure. It was detected during requirement review and rewritten in English for technical documentation.

## Milestone 2
AI tools used: GitHub Copilot was used for SQL and DAO drafts.

Example of poor AI output: a schema draft used a reserved or inconsistent identifier. It was detected during import and corrected.

Example of poor AI output: an initial rerunnable SQL script did not account for phpMyAdmin import context. It was detected through the #1046 error and corrected with a selected-database SQL file.

## Milestone 3
AI tools used: GitHub Copilot was used for routes, services and OpenAPI drafts.

Example of poor AI output: the OpenAPI draft documented only login and services. It was detected during milestone review and expanded.

Example of poor AI output: an initial external API implementation lacked timeout handling. It was detected during code review and curl timeout/error logging were added.

## Milestone 4
AI tools used: GitHub Copilot was used for JWT, middleware, logs and SPA integration.

Example of poor AI output: middleware was initially represented only by placeholder classes. It was detected during an architecture review and replaced with reusable authentication and role-check classes.

Example of poor AI output: login JSON handling failed in direct terminal tests because of Windows/curl shell quoting. Valid JSON-file tests were used and the backend JSON parsing was corrected.
