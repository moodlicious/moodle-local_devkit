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
use local_devkit\local\format\xmldb;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Command to format the db/install.xml file for a specific plugin.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[AsCommand(
    name: 'local:devkit:database:format',
    description: 'Format the db/install.xml file for a specific component.',
)]
class database_format extends Command {
    #[\Override]
    protected function configure(): void {
        $this
            ->addArgument(
                'component',
                InputArgument::REQUIRED,
                'The component name of the plugin.',
            );
    }

    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        $component = $input->getArgument('component');
        $io = new SymfonyStyle($input, $output);
        $plugin = plugins::get_by_component($component);
        if ($plugin === null) {
            $io->error("Component $component not found.");
            return Command::FAILURE;
        }

        $xmlpath = $plugin['directory'] . '/db/install.xml';
        if (!file_exists($xmlpath)) {
            $io->error("install.xml not found at $xmlpath.");
            return Command::FAILURE;
        }

        $result = xmldb::format($xmlpath);
        if ($result !== COMMAND::SUCCESS) {
            $io->error("Failed to write install.xml at $xmlpath.");
            return Command::FAILURE;
        }

        $io->success("Formatted $component db/install.xml at $xmlpath.");

        return Command::SUCCESS;
    }
}
