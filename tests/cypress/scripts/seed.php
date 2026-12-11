<?php
/*
 * Helper of seed.sh, run inside the "phraseanet" container (script read on stdin):
 *
 *   php -- base                  prints the base_id of the first collection
 *   php -- thesaurus <base_id>   creates an empty thesaurus on the databox if it has none
 *   php -- status <base_id>      prints "ready" when every record has its sub-definitions
 *                                and is indexed, otherwise what is still missing
 */

require '/var/alchemy/Phraseanet/vendor/autoload.php';

$app = new Alchemy\Phrasea\CLI('cypress-seed', null, 'prod');
$app->boot();

$mode = $argv[1] ?? '';

if ($mode === 'base') {
    foreach ($app->getDataboxes() as $databox) {
        foreach ($databox->get_collections() as $collection) {
            echo $collection->get_base_id(), PHP_EOL;
            exit(0);
        }
    }
    fwrite(STDERR, "No collection found\n");
    exit(1);
}

$collection = \collection::getByBaseId($app, (int) ($argv[2] ?? 0));
$databox = $collection->get_databox();

if ($mode === 'thesaurus') {
    $now = date('YmdHis');
    $confDir = '/var/alchemy/Phraseanet/lib/conf.d';

    // Same documents as Thesaurus > "repair" (ThesaurusController::loadThesaurus).
    if (!$databox->get_dom_cterms()) {
        $dom = new DOMDocument();
        $dom->load($confDir . '/blank_cterms.xml');
        $dom->documentElement->setAttribute('creation_date', $now);
        $databox->saveCterms($dom);
    }
    if (!$databox->get_dom_thesaurus()) {
        $dom = new DOMDocument();
        $dom->load($confDir . '/blank_thesaurus.xml');
        $dom->documentElement->setAttribute('creation_date', $now);
        $databox->saveThesaurus($dom);
        echo 'thesaurus created on databox ', $databox->get_sbas_id(), PHP_EOL;
    } else {
        echo 'databox ', $databox->get_sbas_id(), ' already has a thesaurus', PHP_EOL;
    }
    exit(0);
}

if ($mode === 'status') {
    // Sub-definitions the specs rely on, by record type.
    $required = ['image' => ['thumbnail', 'preview'], 'video' => ['thumbnail', 'preview']];
    $missing = [];

    $rows = $databox->get_connection()
        ->executeQuery('SELECT record_id FROM record WHERE parent_record_id = 0')
        ->fetchFirstColumn();

    foreach ($rows as $recordId) {
        $record = new \record_adapter($app, $databox->get_sbas_id(), (int) $recordId);
        foreach ($required[$record->getType()] ?? [] as $name) {
            if (!$record->has_subdef($name) || !$record->get_subdef($name)->is_physically_present()) {
                $missing[] = sprintf('record %d (%s): %s', $recordId, $record->getType(), $name);
            }
        }
    }

    $options = $app['elasticsearch.options'];
    $url = sprintf('http://%s:%d/%s/_count', $options->getHost(), $options->getPort(), rawurlencode($options->getIndexName()));
    $count = json_decode((string) @file_get_contents($url), true)['count'] ?? 0;
    if ($count < count($rows)) {
        $missing[] = sprintf('index: %d documents for %d records', $count, count($rows));
    }

    echo $missing ? implode('; ', $missing) : 'ready', PHP_EOL;
    exit(0);
}

fwrite(STDERR, "Usage: php -- base | thesaurus <base_id> | status <base_id>\n");
exit(2);
