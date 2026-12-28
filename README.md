# ResourceFoundation

**ResourceFoundation** is a core component of the BASE3 framework that provides stable resource contracts for entity data, file data, queryable schemas, materialization, metadata-rich resource access, and microservice-ready service boundaries.

It does not choose final implementations. It defines replaceable service slots.
Implementation plugins such as Memora provide concrete services, while consumer plugins depend on these interfaces.
Project plugins or custom bootstraps decide which implementation is active at runtime.

---

## Table of Contents

* [Overview](#overview)
* [Architecture Role](#architecture-role)
* [Core Concepts](#core-concepts)
	* [Entities](#entities)
	* [Files](#files)
	* [Relations](#relations)
	* [Metadata](#metadata)
	* [Tags](#tags)
	* [Profiles](#profiles)
	* [Access](#access)
	* [Structure](#structure)
	* [Activity](#activity)
	* [User Data](#user-data)
* [Key Interfaces](#key-interfaces)
	* [`IEntityDataService`](#ientitydataservice)
	* [`IEntityFileService`](#ientityfileservice)
	* [`IFileStorage`](#ifilestorage)
	* [`IFileStorageFactory`](#ifilestoragefactory)
	* [`IQueryService`](#iqueryservice)
	* [`IReportExporter`](#ireportexporter)
	* [`IQuerySchemaProvider`](#iqueryschemaprovider)
	* [`IQueryCompiler`](#iquerycompiler)
	* [Materialization Interfaces](#materialization-interfaces)
* [Expanded Entity Service Contracts](#expanded-entity-service-contracts)
	* [`IEntityProfileService`](#ientityprofileservice)
	* [`IEntityRelationService`](#ientityrelationservice)
	* [`IEntityMetadataService`](#ientitymetadataservice)
	* [`IEntityTagService`](#ientitytagservice)
	* [`IEntityStructureService`](#ientitystructureservice)
	* [`IEntityActivityService`](#ientityactivityservice)
	* [`IEntityUserDataService`](#ientityuserdataservice)
* [Proxy Layer](#proxy-layer)
* [Implementation Responsibility](#implementation-responsibility)
* [Integration Examples](#integration-examples)
	* [Memora as XRM Backend](#memora-as-xrm-backend)
	* [WebDAV / Nextcloud / File Storage](#webdav--nextcloud--file-storage)
	* [Microservice Deployment](#microservice-deployment)
* [Layer Integration](#layer-integration)
* [Extensibility](#extensibility)
* [Design Rules](#design-rules)
* [Summary](#summary)

---

## Overview

ResourceFoundation defines common interfaces and DTOs for loading, querying, saving, and managing resources.
A resource may be a structured entity, a file entity, a physical or virtual file, a queryable table, a generated/materialized table, or an entity subsystem such as access, tags, metadata, profiles, comments, or user-specific data.

The foundation exists so that other BASE3 plugins can work with resources without knowing the concrete backend.
For example, an assistant plugin can read entity data, a CRM plugin can manage tags and metadata, and a website project can expose the same services through microservices.
All of these consumers should depend on ResourceFoundation contracts rather than on Memora classes, SQL table names, or project-specific services.

---

## Architecture Role

ResourceFoundation is a foundation plugin.
That means it defines stable shared contracts and transport-safe DTOs, but it should not normally contain final storage decisions.

The intended dependency direction is:

```text
Consumer plugin
  -> Base3\ResourceFoundation\Api interface
    -> implementation selected by project composition
```

Concrete examples:

```text
Memora                  implements ResourceFoundation entity contracts
Base3XrmWebsite          exposes selected contracts as microservices
Project plugins          may bind proxies instead of local implementations
Feature plugins          depend on ResourceFoundation, not on Memora
```

This follows the BASE3 rule:

```text
Known services belong in the container.
Discoverable components belong in the class map.
Final choices belong in project plugins or custom bootstraps.
```

ResourceFoundation interfaces are known service slots and are intended to be registered in the container.

---

## Core Concepts

### Entities

Entities are logical data objects addressed through `IEntityDataService`.
They are not tied to one specific table layout.
A concrete backend may store them in one table, multiple tables, document storage, remote APIs, or another service.

Typical entity operations are:

```text
list entries
load one entry
create an entry
patch/update an entry
delete or archive an entry
load optional aspects such as tags, metadata, relations, access, or typed data
```

### Files

Files are represented in two layers:

```text
IEntityFileService  -> file entities and their metadata
IFileStorage        -> physical or virtual file contents
```

This split allows a backend to store file metadata as an entity while storing file bytes in a local directory, WebDAV storage, S3, Nextcloud, or another adapter.

### Relations

Relations connect one entity to other entities.
ResourceFoundation calls this concept relation-level access through `IEntityRelationService`.
A backend such as Memora may implement this through allocation tables, link tables, or graph structures.

### Metadata

Metadata is entry-wide structured data.
It is suitable for external IDs, technical markers, import provenance, structured attributes, or backend-owned information that belongs to the entity as a whole.

### Tags

Tags are lightweight classifications.
They can classify entries, support module-like behavior, and be described or scoped by a concrete backend.

### Profiles

Profiles represent user-specific resource views or query settings.
They are useful for saved filters, active working contexts, table column presets, and other user-owned resource presentation state.

### Access

Access is a native backend concern, not an additional ResourceFoundation authorization subsystem.
Plugins use BASE3 `IAuthorizationService` for decisions and `IAuthorizationAdministrationService`
for native grant administration. Entity query implementations must enforce native resource-access
constraints before returning large result sets. No generic role/grant storage is introduced here.

### Structure

Structure covers reusable resource definitions such as types, modules, scopes, and module-scope relations.
It describes the semantic resource model rather than a single entity instance.

### Activity

Activity covers append-style logs and mutable comments attached to entries.
It is intentionally separate from metadata because logs and comments have their own lifecycle.

### User Data

User data is per-user data attached to an entry.
It is not the same as metadata.

```text
metadata       = shared entry-wide data
user data      = user-specific entry data
```

---

## Key Interfaces

### `IEntityDataService`

Generic CRUD service for entity-like resources.

```php
public function getEntries(array $options = []): array;
public function getEntriesPage(array $options = []): array;
public function getEntry(int|string $id, array $options = []): ?array;
public function createEntry(array $data): int|string;
public function updateEntry(int|string $id, array $patch): int|string;
public function deleteEntry(int|string $id): bool;
```

This interface is the main generic entity boundary.
Concrete implementations may support additional load options, filter options, create verbs, or update verbs, but consumers should keep those options explicit and documented by the implementation they target.

Example:

```php
use Base3\ResourceFoundation\Api\IEntityDataService;

$entry = $entityDataService->getEntry(42, [
	'loadname' => true,
	'loadtags' => true,
	'loadmetadata' => true
]);
```

The bounded page operation (5.1.0) preserves the same native selection
and load options and returns the pre-pagination total:

```php
$page = $entityDataService->getEntriesPage([
	'alloc' => 42,
	'limitcount' => 10,
	'limitoffset' => 20,
	'loadname' => true,
	'loadtype' => true,
	'loadtypename' => true
]);
// ['items' => [...], 'total' => 57]
```

Bounds are integer limit 1..100 and offset 0..10000000. A successful empty
page can still have a positive total. The backend counts distinct readable
matching entries before pagination, including its active profile and native
authorization conditions. It determines stable ordering; a type display name,
when requested, is localized data or null when no description exists.
The original getEntries result and semantics remain unchanged.
The new method is required for implementations of IEntityDataService:
unimplemented page queries must reject explicitly rather than infer a total from
a partial list. Update all concrete implementations and test doubles together.

### `IEntityFileService`

Generic service for file entities.

```php
public function createFile(array $file, array $options = []): array;
public function replaceFile(int|string $id, array $file, array $options = []): array;
public function getFile(int|string $id, array $options = []): ?array;
public function getFileContent(int|string $id, array $options = []): ?string;
public function deleteFile(int|string $id, array $options = []): bool;
```

This interface is used when a file is more than raw bytes and should also exist as an entity with metadata, tags, relations, or access.

### `IFileStorage`

Generic file storage interface independent of entity metadata.

```php
public function list(string $path = ''): array;
public function read(string $path): string;
public function write(string $path, string $content): bool;
public function copy(string $source, string $target): bool;
public function move(string $source, string $target): bool;
public function delete(string $path): bool;
public function mkdir(string $path): bool;
public function rmdir(string $path): bool;
public function exists(string $path): bool;
public function stat(string $path): ?array;
```

`IFileStorage` can be implemented by local storage, WebDAV, Nextcloud, S3, memory-backed storage, or project-specific storage. `copy()` and `move()` operate within one logical storage instance so backends can use native server-side operations where available. Cross-storage transfers remain a responsibility of the calling service.

### `IFileStorageFactory`

`IFileStorageFactory` is the construction boundary for context-specific file storages that cannot be registered as one shared `IFileStorage` instance.

```php
public function openStorage(string $id, string $mode): IFileStorage;
```

The `id` and `mode` values are intentionally implementation-specific. A host adapter can use them for a remote storage profile, an object-specific storage identifier, a storage backend mode, or another stable addressing model. The factory opens an existing logical storage and returns it through the normal `IFileStorage` contract.

The lifecycle and persistence of the storage identifier remain outside the factory. The generic factory does not create identifiers or persist them for the calling domain. This keeps object ownership and storage provisioning at the responsible application boundary.

Use `IFileStorageFactory` when runtime context determines which storage instance is needed. Continue binding `IFileStorage` directly when one shared storage is the final runtime choice.

### `IQueryService`

Generic query service for schema-aware table access.

```php
public function listTables(): array;
public function getTable(string $tableName): ?TableMetadata;
public function executeQuery(array $queryJson): QueryResult;
public function listDomains(): array;
public function listCategories(): array;
public function listTags(): array;
```

The method `executeQuery()` receives a structured query array and returns a `QueryResult` DTO.
This keeps query construction portable and allows implementations to validate query definitions against schema metadata.

### `IReportExporter`

Neutral result-export contract for transforming an already executed `QueryResult` into a string or file representation.

```php
public function setResult(QueryResult $result): self;
public function getResult(): ?QueryResult;
public function toString(): string;
public function toFile(string $filePath): self;
public function getMimeType(): string;
public function getFileExtension(): string;
```

Exporter implementations are discoverable through `IClassMap` and are addressed by their exact `IBase::getName()` value. The exporter contract does not execute queries. Query execution stays behind `IQueryService`, which keeps query implementations independent from presentation/export plugins. See `docs/report-export.md`.

### `IQuerySchemaProvider`

Schema provider for queryable data.

```php
public function getSchema(): array;
public function getTable(string $tableName): ?TableMetadata;
```

Implementations expose table metadata, field metadata, joins, foreign keys, domains, categories, and tags.

### Reporting definition and scope contracts

ResourceFoundation defines the shared contracts used by independent reporting plugins to contribute definitions without depending on DataHawk or Vizion implementations.

```text
IQuerySchemaDefinitionProvider
IMaterializationDefinitionProvider
IReportConfigDefinitionProvider
IReportingScopeDefinitionProvider
IReportingScopeRegistry
IScopedQuerySchemaProvider
IScopedMaterializationManifestProvider
ReportingScopeDefinition
```

Definition providers are discoverable BASE3 components. Each provider owns one technical scope and returns named definition datasets. A dataset may carry an `enabled` flag and contains its declarative `definition`. The storage backend is deliberately outside the contract. A provider may use `ISettingsStore`, files, or another source.

`IReportingScopeDefinitionProvider` groups those technical scopes into one user-facing reporting area. `ReportingScopeDefinition` contains a stable reporting id and label plus the query-schema, materialization and report scopes that belong to that reporting area. For example, an ILIAS reporting plugin can group `ilias_source`, `ilias_materialized` and `ilias_reporting` under one `ILIAS` reporting scope.

`IReportingScopeRegistry` is the known runtime service for resolving those user-facing reporting scopes. Implementations aggregate the discoverable definitions and keep technical scope ownership unambiguous.

Scoped runtime providers still preserve technical scope as part of backend identity. This allows two independent plugins to use the same local table, manifest, or report identifier without exposing those implementation scopes as separate user choices.

### `IQueryCompiler`

Compiler interface for transforming structured query definitions into executable query statements.

```php
public function compile(array $query): QueryStatement;
```

The compiler is usually an implementation detail of a concrete query service.
Consumers should normally depend on `IQueryService`, not on `IQueryCompiler`.

### Materialization Interfaces

ResourceFoundation also contains materialization contracts for generated query structures:

```text
IMaterializationService
IMaterializationManifestProvider
IMaterializationSchemaProvider
IMaterializationRegistry
IMaterializationRunRepository
```

These contracts are used when data needs to be built, refreshed, published, or queried as generated tables.
They are separate from the normal entity service layer.

---

## Expanded Entity Service Contracts

The expanded service contracts model common entity subsystems without exposing implementation tables.
They are intentionally backend-neutral.
A backend may be SQL-based, remote, file-based, graph-based, or proxied through BASE3 microservices.

### `IEntityProfileService`

User-specific resource profiles.

```php
public function getActiveProfile(?int $userId = null): ?array;
public function getProfiles(?int $userId = null, bool $includeArchived = false): array;
public function createProfile(int $userId, array $profile): int|string;
public function updateProfile(int|string $profileId, array $patch): void;
public function archiveProfile(int|string $profileId): void;
public function setActiveProfile(int $userId, int $profileId): void;
```

Use this for saved filters, active profiles, default views, and user-specific entity list configuration.

### `IEntityRelationService`

Entity-to-entity relation management.

```php
public function getRelations(int|string $entryId): array;
public function getRelationIds(int|string $entryId): array;
public function addRelations(int|string $entryId, array $peerIds): void;
public function removeRelations(int|string $entryId, array $peerIds): void;
public function replaceRelations(int|string $entryId, array $peerIds): void;
```

Use this when a consumer needs to manage relation lists without knowing the backend's relation table structure.

### `IEntityMetadataService`

Entry-wide metadata.

```php
public function getMetadata(int|string $entryId): array;
public function getMetadataValue(int|string $entryId, string $name, mixed $default = null): mixed;
public function setMetadata(int|string $entryId, array $metadata): void;
public function removeMetadata(int|string $entryId, array $names): void;
public function replaceMetadata(int|string $entryId, array $metadata): void;
```

Use this for shared, entry-wide metadata.

### `IEntityTagService`

Entry tag and tag catalog management.

```php
public function getEntryTags(int|string $entryId): array;
public function addEntryTags(int|string $entryId, array $tags): void;
public function removeEntryTags(int|string $entryId, array $tags): void;
public function replaceEntryTags(int|string $entryId, array $tags): void;
public function getTags(?string $scope = null): array;
public function describeTag(string $tag, string $description): void;
public function assignTagToScope(string $tag, string $scope): void;
public function removeTagFromScope(string $tag, string $scope): void;
public function assignTagToModule(string $tag, string $module): void;
public function removeTagFromModule(string $tag, string $module): void;
```

Use this for lightweight classification and tag catalog work.

### `IEntityStructureService`

Resource structure and semantic definitions.

```php
public function getTypes(): array;
public function getType(int|string $type): ?array;
public function createType(array $type): int|string;
public function updateType(int|string $typeId, array $patch): void;
public function getModules(): array;
public function getModule(string $module): ?array;
public function createModule(array $module): string;
public function updateModule(string $module, array $patch): void;
public function getScopes(): array;
public function getScope(string $scope): ?array;
public function createScope(array $scope): string;
public function assignModuleToScope(string $module, string $scope): void;
public function removeModuleFromScope(string $module, string $scope): void;
```

Use this for types, modules, scopes, and module-scope relationships.

### `IEntityActivityService`

Logs and comments attached to entries.

```php
public function getLogs(int|string $entryId, array $options = []): array;
public function getActivitySummary(int|string $entryId): array;
public function addLog(int|string $entryId, string $action, ?int $userId = null): void;
public function getComments(int|string $entryId, array $options = []): array;
public function addComment(int|string $entryId, string $comment, ?int $parentId = null): int|string;
public function updateComment(int|string $commentId, string $comment): void;
public function deleteComment(int|string $commentId): void;
```

Use this for audit-like entry history and user comments.

### `IEntityUserDataService`

Per-user entry data.

```php
public function getUserData(int|string $entryId, ?int $userId = null): array;
public function getUserDataValue(int|string $entryId, string $name, mixed $default = null, ?int $userId = null): mixed;
public function setUserData(int|string $entryId, array $data, ?int $userId = null): void;
public function removeUserData(int|string $entryId, array $names, ?int $userId = null): void;
```

Use this for user-specific resource state such as pinned flags, UI state, per-user notes, or personal markers.

---

## Proxy Layer

ResourceFoundation includes proxy classes for microservice-based deployments.
A proxy implements the same ResourceFoundation interface as the local service, but delegates calls to a microservice connector object.

For `EntityDataProxy::getEntries()`, a successfully returned empty array means
that the query had no matches. A `null` connector result means no trustworthy
result was received and raises `RuntimeException`; it is never converted to
an empty result. Other connector exceptions are propagated. Consumers that
reconcile deletions must not interpret a failed remote read as a complete empty
source. The backend still determines the filters, authorization and any
pagination semantics.


The new page method delegates the existing entity-data transport operation
of the same name. The proxy rejects malformed, missing or negative-total
results and never substitutes an empty page on failure.

Proxy classes:

```text
Base3\ResourceFoundation\Proxy\EntityDataProxy
Base3\ResourceFoundation\Proxy\EntityFileProxy
Base3\ResourceFoundation\Proxy\EntityProfileProxy
Base3\ResourceFoundation\Proxy\EntityRelationProxy
Base3\ResourceFoundation\Proxy\EntityMetadataProxy
Base3\ResourceFoundation\Proxy\EntityTagProxy
Base3\ResourceFoundation\Proxy\EntityStructureProxy
Base3\ResourceFoundation\Proxy\EntityActivityProxy
Base3\ResourceFoundation\Proxy\EntityUserDataProxy
```

A project plugin can bind a proxy where a local implementation would normally be used.

Authorization interfaces are defined by `plugin/CoreFoundation/src/Authorization/Api/`. Projects bind
native authority implementations directly. An embedded host must not create a second resource
ACL store or duplicate role management through ResourceFoundation.

---

## Implementation Responsibility

ResourceFoundation does not register final implementations for resource services.
Implementation plugins and project plugins do that.

Example implementation mapping in Memora:

```text
IEntityDataService      -> MemoraEntityDataService
IEntityFileService      -> MemoraEntityFileService
IEntityProfileService   -> MemoraProfileService
IEntityRelationService  -> MemoraRelationService
IEntityMetadataService  -> MemoraMetadataService
IEntityTagService       -> MemoraTagService
IEntityStructureService -> MemoraStructureService
IEntityActivityService  -> MemoraActivityService
IEntityUserDataService  -> MemoraUserDataService
```

A project plugin may replace any of these with another implementation or a proxy.
Reusable plugins should not depend on the concrete Memora class unless they are explicit Memora extension plugins.

---

## Integration Examples

### Memora as XRM Backend

Memora implements ResourceFoundation contracts to access and manage XRM-style entities with support for typed data, names, tags, metadata, access, roles, profiles, and relations.

Example:

```php
$entry = $entityDataService->getEntry(123, [
	'loadtags' => true,
	'loadmetadata' => true,
	'loadaccess' => true
]);

$metadataService->setMetadata(123, [
	'external_id' => 'abc-123'
]);

$tagService->addEntryTags(123, ['important']);
```

### WebDAV / Nextcloud / File Storage

A WebDAV adapter can expose an `IFileStorage` implementation as a DAV endpoint.
The `IFileStorage` interface maps naturally to operations like PROPFIND, GET, PUT, COPY, MOVE, DELETE, MKCOL, and stat-like metadata reads.

Example:

```php
$storage->write('/projects/demo/readme.txt', 'Hello world');
$content = $storage->read('/projects/demo/readme.txt');
```

### Microservice Deployment

A provider runtime can expose ResourceFoundation services as microservices.
A consumer runtime can bind ResourceFoundation proxies to those remote endpoints.

Provider-side:

```text
ResourceFoundation interface
  -> Base3XrmWebsite microservice class
    -> local Memora service
```

Consumer-side:

```text
consumer plugin
  -> ResourceFoundation proxy
    -> remote microservice connector
```

---

## Layer Integration

ResourceFoundation is designed to coexist with other BASE3 foundation areas:

| API | Purpose |
| --- | --- |
| `ResourceFoundation` | Entity data, files, query schemas, metadata, access, relations, profiles, user data |
| `AssistantFoundation` | AI providers, embeddings, vector search, tasks, agents |
| `MediaFoundation` | Images, audio, video, documents, vectors, rendering and editing abstractions |
| `CommunicationFoundation` | Explicit outbound publishing payloads, media attachments, delivery metadata |
| `MessagingFoundation` | Transactional and templated messages, queues, transports, templates, delivery tracking |
| `PublishingFoundation` | Simple discoverable publishing services |
| `UiFoundation` | UI/admin display contracts |

The foundation boundaries allow plugins to exchange stable DTOs and service interfaces without selecting concrete implementations too early.

---

## Extensibility

Developers can extend ResourceFoundation by implementing custom storage or data backends:

```text
DatabaseEntityService       SQL-based entities
MemoraEntityDataService     XRM-style entity storage
WebdavFileStorage           remote file storage
S3FileStorage               cloud object storage
InMemoryFileStorage         tests and temporary data
RemoteEntityProxy           microservice-backed entity access
CustomStructureService      project-specific type/module storage
```

When building a reusable plugin, depend on ResourceFoundation interfaces.
When building a project plugin, bind the final implementation in the container.

---

## Design Rules

* Keep interfaces implementation-neutral.
* Do not expose backend table names in ResourceFoundation interfaces.
* Use constructor injection for consuming services.
* Bind known service implementations in the container.
* Use proxies when the active implementation is remote.
* Keep final runtime choices in project plugins or custom bootstraps.
* Avoid direct dependencies from reusable feature plugins to Memora unless the plugin is explicitly a Memora extension.
* Keep DTOs simple and serializable when they need to cross microservice boundaries.

---

## Summary

ResourceFoundation unifies entity management, file storage, context-specific file-storage factories, query schemas, resource profiles, roles and access, relations, metadata, tags, comments, structure definitions, user data, and microservice-ready proxies under one consistent set of contracts.

It is the foundation for content, document, knowledge, XRM, CRM, and automation features in the BASE3 ecosystem.
Concrete implementations such as Memora provide the actual storage behavior, while consumer plugins remain portable by depending on ResourceFoundation APIs.

## Documentation

- [Frequently Asked Questions](docs/faq.md)
- [Privacy and data processing](PRIVACY.md)

## Confirmed activity reads (5.1.1)

The existing activity proxy distinguishes a confirmed empty list from a
missing, denied or malformed response. Failed reads throw instead of
returning an empty list. A supporting backend may include the current
stored author name as nullable `fullname` with `loadfullname: true`.
Default fields and method signatures are unchanged; there is no second
directory lookup or retry. Native audit log creation remains a trusted
operation and an external endpoint may reject it.

Run `test/Proxy/EntityActivityProxyTest.php` for the empty, malformed,
denied, and name projection cases.

## Bounded activity summary (5.1.2)

`IEntityActivityService::getActivitySummary($entryId)` uses the existing
activity service and proxy. For example, a confirmed response is:

```php
[
	'entry_id' => 22,
	'comment_count' => 3,
	'created' => ['datetime' => '2025-01-01 01:00:00', 'fullname' => null],
	'lastchanged' => ['datetime' => '2025-01-02 01:00:00', 'fullname' => 'Synthetic author']
]
```

The requested identifier is echoed; the count includes all comments and
replies. Select the earliest native creation and latest native non-read
log, resolving equal timestamps by native log ID. Each missing log is
`null`, not an entry timestamp; a missing author name is `null`. The
summary is explicitly read-only and subject to native entry view access.
Consumers receive no comment bodies or full log lists. A failed, denied,
unsupported or malformed response throws, including an incorrect target
identifier. No retry or fallback to downloading activity lists is allowed.
Existing methods and their contracts are unchanged.

Deploy the interface and all concrete implementations together. The proxy
and Memora / Base3XrmWebsite implementations are affected; host usermanager
and authorization adapters do not implement this entity activity interface.
Check additional installed modules before updating the contract. Run
`test/Proxy/EntityActivityProxyTest.php` to verify the new response contract,
including denied, malformed and empty results.

## Entity query and native capabilities

IEntityReadService is the existing bounded query contract, independent of the
inventory and standard IEntityDataService CRUD contract. Both may be implemented
by the same data service. All reads use the current trusted actor, never a
caller-selected actor. An unavailable capability must not be mocked or reported
as a successful empty result.

Criteria are ANDed. entry_ids, entry_uuids, types, modules are OR lists
within their respective criterion. A module uses its registered type and required
system tags. system_tags_all, system_tags_any, system_tags_none have their
usual all/any/exclusion meanings; empty selection lists never broaden a query.
archive supports all, none, archived, defaulting to all.
search accepts query, mode (auto, phonetic, keyword, contains, exact, phrase,
prefix), required_terms, any_terms, excluded_terms. Phrase matches a contiguous
sequence within a field. where accepts a field/operator/value condition or nested
and, or, not expressions (depth 4). Fields include entry identity, name, type,
archive, dellock, created, changed, registered data.FIELD and metadata.KEY with
an optional JSON key path. Typed fields need a known type. related takes a list
of exists/not_exists operators and nested queries (at most three hops); every
path entry must be readable. Negative tests examine only readable matching neighbors.

searchReadEntries accepts the existing four projection sections, up to three
order fields, limit 1..100 and a nonnegative offset. It returns items, total
(optional), limit, offset, has_more, next_offset. The native ID is a stable
ordering tiebreaker; offset pagination is not a concurrent snapshot.
entry_id, uppercase hexadecimal entry_uuid and type are always present in
exact projections. An empty fields list requests only those identities. fields
and nonempty include are mutually exclusive. In exact projections unrequested
fields are omitted, selected but missing values are null, and whole sections
cannot be combined with individual keys of that section. countReadEntries
counts distinct readable entries; aggregateReadEntries supports count, sum,
min, max and avg over validated numeric fields, up to two grouping fields,
month buckets or a single system_tag/metadata_key count grouping. Hidden rows
never contribute. getReadFields exposes the installed readable typed schema.
Backend-specific search implementations and physical schemas remain backend-owned.

IEntityTypeCatalog and IEntitySystemTagCatalog expose existing registered
definitions, not a second catalog. EntityFieldPolicy shares the existing
credential-key redaction and field vocabulary; backend-specific schema exclusions
still apply. It is not a free-text secret scanner.

IEntityTransactionalWriteService extends the existing entity data API with
its local transaction and writable field schema. A PHP callback executes only
inside the native transaction; it is not a transport operation.
IEntityStructureAdministrationService preserves existing prepare/commit
fingerprints and native authorization. Neither grants new rights.

IEntityInventoryReader, IEntityInventoryGrantReader and IEntityReaderIdentity
are native indexing capabilities. Inventory snapshots contain unrestricted
entries and direct grants, so they must never be exposed to interactive tools
or remote publication connections. The reader identity is only a retrieval
candidate prefilter; every result still requires native authorization.
EntryChangedEvent identifies the source system and committed affected IDs.
The existing event dispatcher can match *EntryChangedEvent; consumers must
check the event type and source. No data are stored here.
