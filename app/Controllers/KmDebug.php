<?php

namespace App\Controllers;

use CodeIgniter\Controller;

/**
 * Temporary diagnostic endpoint for the Render deployment.
 * Remove once the PostgreSQL port is verified.
 */
class KmDebug extends Controller
{
    public function logs()
    {
        if ($this->request->getGet('k') !== 'kdbg-2f9a41') {
            return $this->response->setStatusCode(404)->setBody('Not found');
        }

        $files = glob(WRITEPATH . 'logs/log-*.log') ?: [];
        sort($files);
        $out = '';
        foreach (array_slice($files, -3) as $file) {
            $out .= "\n===== " . basename($file) . " =====\n" . file_get_contents($file);
        }

        return $this->response
            ->setContentType('text/plain')
            ->setBody($out === '' ? 'No log files.' : $out);
    }
}
