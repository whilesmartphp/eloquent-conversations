# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and this project
adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-08-03

### Added

- Configurable HTTP controllers, requests, resources, response formatting, routes, middleware, and lifecycle hooks.
- Opt-in queued message delivery with provider-specific records, retries, leases, and lifecycle events.

## [1.0.0] - 2026-06-11

### Added

- Initial release: polymorphic conversations (chatrooms) with messages and participants.
- `Conversation`, `Message`, and `ConversationParticipant` models with config-driven table names, optional UUID keys, and soft deletes.
- Owner-access scoped REST API: conversations resource, nested messages and participants, and a read-receipt endpoint.
- `HasConversations` and `ParticipatesInConversations` traits for host models.
- `ConversationCreated`, `MessageCreated`, and `ParticipantJoined` domain events for host bridging.
