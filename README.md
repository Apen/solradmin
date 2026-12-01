# solradmin

[![Latest Stable Version](https://img.shields.io/packagist/v/apen/solradmin?label=version)](https://packagist.org/packages/apen/solradmin)
[![Total Downloads](https://img.shields.io/packagist/dt/apen/solradmin)](https://packagist.org/packages/apen/solradmin)
[![TYPO3](https://img.shields.io/badge/TYPO3-14.3-orange.svg?style=flat-square)](https://typo3.org/)
[![TYPO3](https://img.shields.io/badge/TYPO3-13.4-orange.svg?style=flat-square)](https://typo3.org/)

>  With this module you can directly access your solr module, search records with an interface, delete some specifics records and do other operations (with multi core support)

## What does it do?

With this module you can directly access your solr module, search records with an interface, delete some specifics records.

Do not hesitate to contact me if you have any good ideas.

SolrAdmin supports TYPO3 13.4 LTS and 14.3 LTS.

## Screenshots

![](https://raw.githubusercontent.com/Apen/solradmin/master/Resources/Public/Images/solradmin-list.png)

## Settings

Install with `composer require apen/solradmin`. The module is available under **System → Solr Admin**.

The extension loads its default connection settings automatically. Customize them in global TypoScript, for example by calling `ExtensionManagementUtility::addTypoScriptSetup()` from the `ext_localconf.php` of a site package that depends on SolrAdmin. TYPO3 14.3 reads only global TypoScript for this backend module.

To replace the default connection and define your own, use the following setup.

```typoscript
module.tx_solradmin {
    settings {
        itemsPerPage = 10
        connections >
        connections {
            dev {
                scheme = https
                host = 127.0.0.1
                port = 8983
                path = /solr/core_fr/
                fieldList = id,site,title,url
            }
        }
    }
}
```
