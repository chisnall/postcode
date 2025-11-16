<?php

test('deleteDirectory()', function () {
    // Go multi-level with the directories and files
    $tempDirectory1 = '/tmp/deleteDirectoryTest';
    $tempDirectory2 = '/tmp/deleteDirectoryTest/level2';
    $tempDirectory3 = '/tmp/deleteDirectoryTest/level2/level3';

    mkdir(directory: $tempDirectory3, recursive: true);
    touch("$tempDirectory1/file1.txt");
    touch("$tempDirectory2/file2.txt");
    touch("$tempDirectory3/file3.txt");

    $result = deleteDirectory($tempDirectory1);

    expect($result)->toBeTrue()
        ->and(file_exists($tempDirectory1))->toBeFalse();
});

test('deleteDirectory() handles exception - directory does not exist', function () {
    $directory = '/tmp/directory-does-not-exist';

    expect(fn () => deleteDirectory($directory))
        ->toThrow(Exception::class, 'Directory does not exist');
});

test('deleteDirectory() handles exception - path is not a directory', function () {
    $file = '/tmp/this-is-a-file-not-a-directory';

    touch($file);

    expect(fn () => deleteDirectory($file))
        ->toThrow(Exception::class, 'Path is not a directory');

    unlink($file);
});

test('deleteDirectory() handles exception - permission issue (directory)', function () {
    // This directory is not writable, therefore cannot be removed
    $directory = '/proc/tty/ldisc';

    expect(fn () => deleteDirectory($directory))
        ->toThrow(Exception::class, 'Permission denied');
});

test('deleteDirectory() handles exception - permission issue (file)', function () {
    // This directory includes a file that is not writable, therefore cannot be removed
    $directory = '/proc/driver';

    expect(fn () => deleteDirectory($directory))
        ->toThrow(Exception::class, 'Permission denied');
});
