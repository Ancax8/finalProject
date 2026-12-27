<?php

/** Authenticated user data used to populate the session. */
final class User
{
    private int $id;
    private int $roleId;
    private string $fullName;
    private string $username;
    private string $roleName;
    private $picture;

    public function __construct(
        int $id,
        int $roleId,
        string $fullName,
        string $username,
        string $roleName,
        $picture
    ) {
        $this->id = $id;
        $this->roleId = $roleId;
        $this->fullName = $fullName;
        $this->username = $username;
        $this->roleName = $roleName;
        $this->picture = $picture;
    }

    public static function fromDatabaseRow(array $row): self
    {
        return new self(
            (int) $row['id_user'],
            (int) $row['id_role'],
            (string) $row['fullname'],
            (string) $row['username'],
            (string) $row['role_name'],
            $row['gambar'] ?? null
        );
    }

    public function toSessionData(): array
    {
        return [
            'id_user' => $this->id,
            'id_role' => $this->roleId,
            'fullname' => $this->fullName,
            'username' => $this->username,
            'role_name' => $this->roleName,
            'gambar' => $this->picture,
        ];
    }
}
