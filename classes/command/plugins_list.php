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

declare(strict_types=1);

namespace local_devkit\command;

use local_devkit\local\api\plugins;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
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
    name: 'local:devkit:plugins:list',
)]
class plugins_list extends Command {
    #[\Override]
    protected function configure(): void {
        $this
            ->addOption('json', null, InputOption::VALUE_OPTIONAL, 'Outputs json', false)
            ->addOption('include-standard', null, InputOption::VALUE_OPTIONAL, 'Include Moodle standard plugins', false);
    }

    #[\Override]
    public function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $io = new SymfonyStyle($input, $output);
        $json = $input->getOption('json');
        $includestandard = $input->getOption('include-standard');

        $results = plugins::list($includestandard);

        if ($json === true) {
            $jsonstring = json_encode($results);
            if ($jsonstring === false) {
                $io->error("Error serializing JSON.");
                return 1;
            }

            $io->write($jsonstring);
            $io->writeln("");
            return 0;
        }

        $io->table(
            ['Type', 'Name', 'Component', 'Version', 'Release', 'Location'],
            array_filter(
                array_map(
                    fn(array $result): array => [
                        $result['type'],
                        $result['name'],
                        $result['component'],
                        $result['version'],
                        $result['release'],
                        $result['directory'],
                    ],
                    $results,
                ),
            ),
        );

        return 0;
    }
}
