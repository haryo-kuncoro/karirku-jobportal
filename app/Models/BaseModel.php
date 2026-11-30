<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Dasar semua model: hasil berupa object, hapus lunak (deleted_at), dan timestamp otomatis.
 */
abstract class BaseModel extends Model
{
    protected $returnType     = 'object';
    protected $useAutoIncrement = true;
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $dateFormat     = 'datetime';
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $deletedField   = 'deleted_at';
    protected $protectFields  = true;
}
