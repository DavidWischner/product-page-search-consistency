# Spryker ProductPageSearchConsistency Module

A standalone Spryker module with a console command that compares the product page search index (Elasticsearch)
with the page search tables `spy_product_concrete_page_search` and `spy_product_abstract_page_search`.

It finds two kinds of inconsistencies:

- **Orphaned documents**: in the search index, but no page search entry in the database. They are left behind,
  for example, when an unpublish event got lost. They show up in the shop as products that no longer exist.
- **Missing documents**: a page search entry in the database, but no document in the search index. The command
  prints the `sync:data` commands that re-sync them.

## Features

- `product-page-search:index-consistency` console command for all stores or selected stores
- Count-only mode that compares the total number of search documents with the number of page search entries
- Reads the index with a scroll (in index order) and the tables with keyset pagination, so memory and cluster load
  stay flat on large catalogs
- Lists orphaned and missing documents; deletes orphaned documents only with `--delete`
- Checks each orphaned document against the database again right before it is deleted
- Suggests `sync:data` commands for missing documents, split into chunks or as one full re-sync of the type
- Fully standalone and installable via Composer

## Requirements

- Spryker with `spryker/product-page-search` and `spryker/search-elasticsearch`
- Elasticsearch 7 (`ruflin/elastica` 7.x)
- PHP 8.2 or newer

## Installation

### 1. Add the repository to `composer.json` and install

```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/DavidWischner/product-page-search-consistency"
        }
    ]
}
```

```bash
composer require spryker-community/product-page-search-consistency:^1.0.0
```

### 2. Add the `SprykerCommunity` namespace to the core namespaces

The kernel only resolves facades, factories and configs of namespaces that are listed in `CORE_NAMESPACES`.

**`config/Shared/config_default.php`**

```php
$config[KernelConstants::CORE_NAMESPACES] = [
    'SprykerCommunity',
    // ...
    'Spryker',
];
```

### 3. Generate transfer objects

```bash
vendor/bin/console transfer:generate
```

### 4. Register the console command

**`src/Pyz/Zed/Console/ConsoleDependencyProvider.php`**

```php
use SprykerCommunity\Zed\ProductPageSearchConsistency\Communication\Console\ProductPageSearchIndexConsistencyConsole;

protected function getConsoleCommands(Container $container): array
{
    $commands = [
        // ...
        new ProductPageSearchIndexConsistencyConsole(),
    ];
}
```

## Usage

```bash
# Compare counts and list orphaned and missing documents for all stores and both document types
vendor/bin/console product-page-search:index-consistency

# Only compare the counts
vendor/bin/console product-page-search:index-consistency --count-only

# Only orphaned concrete products in store DE
vendor/bin/console product-page-search:index-consistency -s DE -t product_concrete -c orphaned

# Delete orphaned documents (asks for confirmation; non-interactive runs need --force)
vendor/bin/console product-page-search:index-consistency -c orphaned --delete
vendor/bin/console product-page-search:index-consistency -c orphaned --delete --force --no-interaction
```

| Option | Short | Description |
|---|---|---|
| `--store` | `-s` | Store to check, can be repeated. Default: all stores. |
| `--type` | `-t` | `product_concrete` or `product_abstract`, can be repeated. Default: both. |
| `--check` | `-c` | `orphaned` or `missing`, can be repeated. Default: both. |
| `--batch-size` | `-b` | Documents or entries read per request. Default 1000, maximum 5000. |
| `--count-only` | | Only compare the totals. |
| `--delete` | | Delete orphaned documents. Requires the `orphaned` check. Missing documents are never changed. |
| `--force` | `-f` | Delete without confirmation prompt. Required in non-interactive runs. |

The command exits with a non-zero code when an option is invalid, the deletion is not confirmed, or a document
could not be deleted.

### Things to know

- Run it after the sync queues are processed. An entry whose sync message is still waiting in the queue is reported
  as missing.
- Between the last database check and the delete request there is a short window. A document published within it is
  deleted as well and comes back with its next publish.
- The count difference is always about the whole index, even when only one check runs.

## Configuration

Extend the module config on project level to change the defaults.

**`src/Pyz/Zed/ProductPageSearchConsistency/ProductPageSearchConsistencyConfig.php`**

```php
namespace Pyz\Zed\ProductPageSearchConsistency;

use SprykerCommunity\Zed\ProductPageSearchConsistency\ProductPageSearchConsistencyConfig as SprykerCommunityProductPageSearchConsistencyConfig;

class ProductPageSearchConsistencyConfig extends SprykerCommunityProductPageSearchConsistencyConfig
{
    protected const DEFAULT_BATCH_SIZE = 500;

    protected const ORPHANED_SEARCH_DOCUMENT_DELETE_PAUSE_IN_MICROSECONDS = 500000;
}
```

| Method | Default | Purpose |
|---|---|---|
| `getDefaultBatchSize()` | 1000 | Batch size without `--batch-size` |
| `getMaxBatchSize()` | 5000 | Upper limit of `--batch-size` |
| `getFullSyncMissingRatio()` | 0.5 | Share of missing documents above which one full re-sync is suggested |
| `getMaxIdsPerSyncCommand()` | 500 | IDs per suggested `sync:data` command |
| `getOrphanedSearchDocumentDeletePauseInMicroseconds()` | 200000 | Pause between two delete batches |
| `getOrphanedSearchDocumentSourceFields()` | SKU and name fields | Source fields printed for orphaned documents |
| `getDocumentTypes()` | `product_concrete`, `product_abstract` | Supported document types |

The Elasticsearch connection and the index prefix are read from the same config keys as `spryker/search-elasticsearch`
(`SearchElasticsearchConstants::HOST`, `PORT`, `TRANSPORT`, `AUTH_HEADER`, `EXTRA`, `CLIENT_CONFIGURATION`,
`INDEX_PREFIX`). The index name is built as `<prefix>_<store>_page` in lower case, the same way as the search client.

## Architecture

```
Communication/Console/ProductPageSearchIndexConsistencyConsole
  └─ ProductPageSearchConsistencyFacade
       ├─ Reader/SearchDocumentCountReader      counts documents per type
       ├─ Reader/OrphanedSearchDocumentReader   scrolls the index, keeps IDs without table entry
       ├─ Reader/MissingSearchDocumentReader    pages through the table, keeps keys without document
       ├─ Deleter/OrphanedSearchDocumentDeleter re-checks the table, then bulk-deletes
       ├─ Elasticsearch/*                       Elastica access and index name
       └─ Persistence/ProductPageSearchConsistencyRepository
```

## License

MIT, see [LICENSE](LICENSE).
