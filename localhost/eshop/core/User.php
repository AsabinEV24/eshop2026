
<?php



class User
{
    private ?int $id;
    private string $login;
    private string $password;
    private string $email;
    private string $created;

    public function __construct(
        string $login,
        string $password,
        string $email,
        ?int $id = null,
        string $created = ''
    ) {
        $this->id = $id;
        $this->login = trim($login);
        $this->password = $password;
        $this->email = trim($email);
        $this->created = $created;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getLogin(): string
    {
        return $this->login;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getCreated(): string
    {
        return $this->created;
    }

    public function setCreated(string $created): void
    {
        $this->created = $created;
    }
}
