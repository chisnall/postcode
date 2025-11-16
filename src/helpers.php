<?php

// Recursively delete a directory - used in Pest testing
if (! function_exists('deleteDirectory')) {
    /**
     * @param  string  $path
     * @return bool
     *
     * @throws Exception
     */
    function deleteDirectory(string $path): bool
    {
        // Confirm path exists
        if (! file_exists($path)) {
            throw new Exception('Directory does not exist');
        }

        // Confirm path is a directory
        if (! is_dir($path)) {
            throw new Exception('Path is not a directory');
        }

        // Get files and directories
        $items = array_diff(scandir($path), ['.', '..']);

        // Attempt to delete each item
        try {
            foreach ($items as $item) {
                $fullPath = "$path/$item";

                if (is_dir($fullPath)) {
                    deleteDirectory($fullPath);
                } else {
                    // ErrorException on error
                    unlink($fullPath);
                }
            }

            // ErrorException on error
            rmdir($path);
        } catch (Throwable $exception) {
            throw new Exception('Permission denied');
        }

        return true;
    }
}
