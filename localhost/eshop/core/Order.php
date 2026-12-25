
<?php


class Order
{
    private string $customer;
    private string $email;
    private string $phone;
    private string $address;
    private string $id;
    private string $created;

    /**
     * Список товаров заказа:
     * [id книги => количество].
     */
    private array $items;

    public function __construct(
        string $customer,
        string $email,
        string $phone,
        string $address,
        array $items = [],
        string $id = '',
        string $created = ''
    ) {
        $this->customer = trim($customer);
        $this->email = trim($email);
        $this->phone = trim($phone);
        $this->address = trim($address);
        $this->items = $items;
        $this->id = $id;
        $this->created = $created;
    }

    public function getCustomer(): string
    {
        return $this->customer;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getCreated(): string
    {
        return $this->created;
    }

    public function setCreated(string $created): void
    {
        $this->created = $created;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function setItems(array $items): void
    {
        $this->items = $items;
    }
}
