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
 * Get information about a specific database table.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[AsCommand(
    name: 'local:devkit:database:table',
    description: 'Get information about a specific database table.',
)]
class database_table extends Command {
    #[\Override]
    protected function configure(): void {
        $this
            ->addArgument(
                'tablename',
                InputArgument::REQUIRED,
                'The table name.',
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
        $tablename = $input->getArgument('tablename');
        $format = $input->getOption('format');
        $io = new SymfonyStyle($input, $output);

        try {
            $table = self::get_data($tablename);

            match ($format) {
                'table' => database_show::display_table_table($io, $table),
                'json' => self::display_json($io, $table),
                default => throw new Exception('Unknown format, available formats are table,json'),
            };

            return Command::SUCCESS;
        } catch (\Throwable $th) {
            $io->error($th->getMessage());
            return Command::FAILURE;
        }
    }

    /**
     * Helper function to get required data for this command.
     * @throws Exception
     * @return database_schema\table
     */
    public static function get_data(string $tablename) {
        $table = database::find_table($tablename);
        if (!$table instanceof table) {
            throw new Exception("Table with name '$tablename' not found.");
        }
        return $table;
    }

    /**
     * Displays table as JSON.
     */
    public static function display_json(SymfonyStyle $io, database_schema\table $data): void {
        $io->writeln(json_encode(self::process_json($data), JSON_THROW_ON_ERROR));
    }

    /**
     * Processes json for output.
     */
    public static function process_json(database_schema\table $data): database_schema\table {
        return $data;
    }
}
