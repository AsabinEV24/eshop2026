
<?php


class Book
{
    private ?int $id;
    private string $title;
    private string $author;
    private string $price;
    private int $pubyear;

    public function __construct(
        string $title,
        string $author,
        string $price,
        int $pubyear,
        ?int $id = null
    ) {
        $this->id = $id;
        $this->title = trim($title);
        $this->author = trim($author);
        $this->price = $price;
        $this->pubyear = $pubyear;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function getPubyear(): int
    {
        return $this->pubyear;
    }
}
