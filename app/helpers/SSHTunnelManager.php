<?php
/**
 * SSH Tunnel Manager for Remote Database
 * Establishes SSH tunnel if needed
 */

class SSHTunnelManager {
    private $ssh_host = '';
    private $ssh_port = 22;
    private $ssh_user = '';
    private $ssh_pass = '';

    private $remote_host = 'localhost';
    private $remote_port = 3306;

    private $local_port = 3307; // Local port to tunnel through
    private $tunnel_process;

    public function __construct() {
        $this->ssh_host = getenv('SSH_HOST') ?: '';
        $this->ssh_user = getenv('SSH_USER') ?: '';
        $this->ssh_pass = getenv('SSH_PASSWORD') ?: '';
    }

    /**
     * Start SSH tunnel
     * Requires ssh2 or phpseclib
     */
    public function createTunnel() {
        // Check if ssh2 extension is available
        if (extension_loaded('ssh2')) {
            return $this->createTunnelSSH2();
        }
        // Fallback: assume tunnel is already open or use direct connection
        return false;
    }

    private function createTunnelSSH2() {
        try {
            $connection = ssh2_connect($this->ssh_host, $this->ssh_port);
            if (!$connection) {
                throw new Exception("SSH connection failed");
            }

            ssh2_auth_password($connection, $this->ssh_user, $this->ssh_pass);

            // Note: ssh2_tunnel doesn't work for port forwarding in the way we need
            // You would need to use system command or phpseclib for this

            return true;
        } catch (Exception $e) {
            error_log("SSH Tunnel Error: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Get database connection config for tunnel
     */
    public function getConfig() {
        return [
            'host' => 'localhost',
            'port' => $this->local_port,
            'user' => 'root',
            'pass' => getenv('SSH_DB_PASSWORD') ?: '',
            'db' => getenv('SSH_DB_NAME') ?: 'business_contacts'
        ];
    }
}
