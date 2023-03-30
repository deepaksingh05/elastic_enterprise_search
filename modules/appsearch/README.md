# Elastic Enterprise Search

**Old version: [https://drupal.org/project/elastic\_appsearch](https://drupal.org/project/elastic_appsearch)**

This module is similar to [Search API Solr,](https://www.drupal.org/project/search_api_solr "Search API Solr") What _Search API Solr_ is for Solr, this is for **_[Elastic Enterprise Search](https://www.elastic.co/enterprise-search/)_**.

This module allows Drupal to connect with elastic enterprise search. [Elastic App search](https://www.elastic.co/enterprise-search/ "Elastic App search") is also known as **_Elastic enterprise search_**. Elastic Enterprise search is an elastic product that is built on top of elastic search. Elastic enterprise search provides the capability to add search functionality to any website. This also provides search analytics along with the search. The features of Elastic Enterprise Search are:

1. Top search keywords
2. Top search keywords with no results
3. Top search results with clicks
4. Top search results with no clicks
5. UI to add synonyms
6. Ability to Currat search result
7. Pin certain results on top for a specific keyword
8. Ability to adjust the weight on indexed fields
9. Ability to create multiple search engine
10. Fine tune the search results
11. Ability to choose search filters, sorting options and search result title and link

## Dependency

- Search API
- Elastic Enterprise Search PHP SDK

This module uses [https://github.com/elastic/enterprise-search-php](https://github.com/elastic/enterprise-search-php) PHP SDK to do all the operations with Elastic Enterprise search.

## Installation

## Features

1. Ability to create Multiple Server
2. Ability to create multiple Engines within that server
3. Ability to choose the fields for indexing for each engine
4. Ability to choose the field types for schema
5. Ability to create multiple UI for each search engine
6. Each Search UI is available as a drupal block that can be enabled on any page
7. Ability to choose content types for indexing for each engine
8. Batch indexing of documents

## Limitation

Elastic Enterprise Search provides the ability to index a maximum of 64 fields in each document. There is no option to delete the previously indexed field. You have to delete the complete engine and recreate the new one with the new schema
