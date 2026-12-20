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

use local_devkit\local\mcp\tools\database;
use local_devkit\local\mcp\tools\env;
use local_devkit\local\mcp\tools\lint;
use local_devkit\local\mcp\tools\plugins;
use Mcp\Server;
use Mcp\Server\Transport\StdioTransport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Command to start the MCP server.
 *
 * @package   local_devkit
 * @copyright 2026 Felix Yeung
 * @license   https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[AsCommand(name: 'local:devkit:mcp:serve')]
class mcp_serve extends Command {
    #[\Override]
    protected function execute(
        InputInterface $input,
        OutputInterface $output,
    ): int {
        global $CFG;

        // Autoload.
        $vendorautoload = $CFG->dirroot . '/local/devkit/vendor/autoload.php';
        if (file_exists($vendorautoload)) {
            require_once($vendorautoload);
        }

        // Build and run the server.
        $server = Server::builder()
            ->setServerInfo('Moodle devkit plugin MCP server', '0.0.1')
            ->addTool(plugins::list_plugins(...))
            ->addTool(database::db_show_tables(...))
            ->addTool(database::db_get_table(...))
            ->addTool(lint::list_linters(...))
            ->addTool(lint::lint_files(...))
            ->addTool(env::env_overview(...))
            ->build();

        $transport = new StdioTransport();
        $server->run($transport);

        return 0;
    }
}
