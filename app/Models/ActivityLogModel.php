<?php

namespace App\Models;

use CodeIgniter\Model;

class ActivityLogModel extends Model
{
    protected $table         = 'activity_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = ['user_id', 'activity', 'description', 'ip_address'];
    protected $useTimestamps = true;

    public function record(string $activity, ?string $description = null, ?int $userId = null): void
    {
        $request = service('request');
        $isCli   = ! $request instanceof \CodeIgniter\HTTP\IncomingRequest;

        $this->skipValidation(true);
        $this->insert([
            'user_id'     => $userId ?? ($isCli ? null : session('user_id')),
            'activity'    => $activity,
            'description' => $description !== null ? mb_substr($description, 0, 255) : null,
            'ip_address'  => $isCli ? 'cli' : $request->getIPAddress(),
        ]);
    }

    public function forUser(int $userId, int $limit = 15): array
    {
        return $this->where('user_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->findAll($limit);
    }

    public function latest(int $limit = 20): array
    {
        return $this->db->table('activity_logs')
            ->select('activity_logs.*, users.name AS user_name')
            ->join('users', 'users.id = activity_logs.user_id', 'left')
            ->orderBy('activity_logs.created_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }
}
