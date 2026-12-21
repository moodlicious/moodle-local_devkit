<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_devkit\command;

use Exception;
use local_devkit\local\api\database;
use local_devkit\local\schema\database as database_schema;
use local_devkit\local\schema\database\table;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Command to list all installed plugins.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[AsCommand(
    name: 'local:devkit:database:show',
    description: 'List all database tables or only tables of a specific component.',
)]
class database_show extends Command {
    #[\Override]
    protected function configure(): void {
        $this
            ->addArgument(
                'component',
                InputArgument::OPTIONAL,
                'The component name of the plugin.',
            )->addOption(
                'format',
                null,
                InputOption::VALUE_OPTIONAL,
                'What format to display (table/json)',
                'table',
                ['table', 'json'],
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $component = $input->getArgument('component');
        $format = $input->getOption('format');
        $io = new SymfonyStyle($input, $output);
        $plugintables = [];
        try {
            $plugintables = self::get_data($component);

            match ($format) {
                'table' => self::display_table($io, $plugintables),
                'json' => self::display_json($io, $plugintables),
                default => throw new Exception('Unknown format, available formats are table,json'),
            };

            return 0;
        } catch (\Throwable $th) {
            $io->error($th->getMessage());
            return 1;
        }
    }

    /**
     * Helper function to get the data for this command.
     * @throws Exception
     * @return database_schema[]
     */
    public static function get_data(?string $component): array {
        $plugintables = [];
        if ($component !== null) {
            $plugintable = database::list_plugin_tables($component);
            if (!$plugintable instanceof database_schema) {
                throw new Exception("Component '$component' does not define db/install.xml.");
            }
            $plugintables[] = $plugintable;
        } else {
            $plugintables = database::list_tables();
        }

        return $plugintables;
    }

    /**
     * Displays tables as a table.
     * @param database_schema[] $data
     */
    public static function display_table(SymfonyStyle $io, array $data): void {
        foreach ($data as $database) {
            $io->title($database->name);
            if ($database->comment !== null) {
                $io->comment($database->comment);
            }

            $io->text('Tables');
            $io->listing(
                array_map(
                    fn(table $table): string => "{$table->name}: {$table->comment}",
                    $database->tables,
                ),
            );
        }
    }

    /**
     * Displays table
     */
    public static function display_table_table(SymfonyStyle $io, database_schema\table $table): void {
        $io->section("Table: {$table->name}");
        if ($table->comment !== null) {
            $io->comment($table->comment);
        }

        $io->text('Fields');
        $io->table(
            ['name', 'type', 'comment'],
            array_map(fn(database_schema\field $field): array => [
                $field->name,
                $field->type,
                $field->comment,
            ], $table->fields),
        );

        $io->text('Indexes');
        $io->table(
            ['name', 'fields', 'unique', 'comment'],
            array_map(fn(database_schema\index $index): array => [
                $index->name,
                implode(',', $index->fields),
                $index->unique,
                $index->comment,
            ], $table->indexes),
        );

        $io->text('Keys');
        $io->table(
            ['name', 'type', 'fields', 'references', 'comment'],
            array_map(fn(database_schema\key $key): array => [
                $key->name,
                $key->type,
                implode(',', $key->fields),
                $key->references->table !== null
                ? $key->references->table . '.' . implode(',', $key->references->fields)
                : '',
                $key->comment,
            ], $table->keys),
        );
    }

    /**
     * Displays tables as JSON.
     * @param database_schema[] $data
     */
    public static function display_json(SymfonyStyle $io, array $data): void {
        $io->writeln(json_encode(self::process_json($data), JSON_THROW_ON_ERROR));
    }

    /**
     * Process json for display.
     * @param database_schema[] $data
     * @return array{name: string, tables: array{name: string, comment: string|null}[]}[]
     */
    public static function process_json(array $data): array {
        $json = [];
        foreach ($data as $database) {
            $json[] = [
                'name' => $database->name,
                'comment' => $database->comment,
                'tables' => array_map(fn(table $table): array => [
                    'name' => $table->name,
                    'comment' => $table->comment,
                ], $database->tables),
            ];
        }
        return $json;
    }
}
