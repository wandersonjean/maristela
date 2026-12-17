<?php
/**
 * Script de atualização para o bloco Maristtela.
 * @package block_maristtela
 */
defined('MOODLE_INTERNAL') || die();

function xmldb_block_maristtela_upgrade($oldversion) {
    global $DB;
    $dbman = $DB->get_manager();

    // --- CORREÇÃO CRÍTICA ---
    // A condição agora usa a nova versão do seu plugin.
    // Isto irá GARANTIR que o Moodle execute este código e crie a tabela de logs.
    if ($oldversion < 2024081601) {
        $table = new xmldb_table('block_maristtela_log');

        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('usermessage', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
        $table->add_field('airesponse', XMLDB_TYPE_TEXT, null, null, null, null, null);
        $table->add_field('contextid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);

        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('userid_fk', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);

        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }
        upgrade_block_savepoint(true, 2024081601, 'maristtela');
    }
    return true;
}
