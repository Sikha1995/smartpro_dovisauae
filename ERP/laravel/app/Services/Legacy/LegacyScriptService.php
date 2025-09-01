<?php

namespace App\Services\Legacy;

use Illuminate\Support\Facades\Log;
use Exception;

abstract class LegacyScriptService
{
    protected string $scriptsPath;

    public function __construct()
    {
        $this->scriptsPath = dirname(dirname(base_path())) . '/scripts';
    }

    /**
     * Execute a legacy PHP script as a subprocess
     *
     * @param string $scriptName
     * @param array $arguments
     * @return string
     * @throws Exception
     */
    protected function executeScript(string $scriptName, array $arguments = []): string
    {
        $scriptPath = "{$this->scriptsPath}/{$scriptName}.php";
        if (!file_exists($scriptPath)) {
            throw new Exception("Script not found: {$scriptName}");
        }

        // Build command with arguments
        $command = [config('app.php_binary'), escapeshellarg($scriptPath)];
        
        // Add arguments
        foreach ($arguments as $key => $value) {
            if (is_bool($value)) {
                if ($value) {
                    $command[] = "--{$key}";
                }
                continue;
            }
            $command[] = "--{$key}=" . escapeshellarg($value);
        }

        $command = implode(' ', $command);
        
        try {
            $output = [];
            $resultCode = null;
            
            exec("cd " . escapeshellarg($this->scriptsPath) . " && " . $command, $output, $resultCode);

            if ($resultCode !== 0) {
                Log::error("Legacy script error", [
                    'script' => $scriptName,
                    'error' => implode("\n", $output),
                    'arguments' => $arguments,
                    'command' => $command
                ]);
                throw new Exception(implode("\n", $output));
            }

            return trim(implode("\n", $output));
        } catch (Exception $e) {
            Log::error("Failed to execute legacy script", [
                'script' => $scriptName,
                'error' => $e->getMessage(),
                'arguments' => $arguments,
                'command' => $command
            ]);
            throw $e;
        }
    }

    /**
     * Handle the execution of the legacy script
     *
     * @param array $data Input data for the script
     * @return mixed
     */
    abstract public function handle(array $data);
} 