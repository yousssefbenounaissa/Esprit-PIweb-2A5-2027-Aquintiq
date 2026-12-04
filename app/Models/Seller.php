<?php
class Seller {
    private ?int $id = null;
    private string $firstName;
    private string $lastName;
    private ?string $phone;

    public function __construct(string $firstName, string $lastName, ?string $phone = null) {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->phone = $phone;
    }

    // Getters
    public function getId(): ?int { return $this->id; }
    public function getFirstName(): string { return $this->firstName; }
    public function getLastName(): string { return $this->lastName; }
    public function getPhone(): ?string { return $this->phone; }
    public function getFullName(): string { return $this->firstName . ' ' . $this->lastName; }

    // Setters
    public function setId(int $id): void { $this->id = $id; }
    public function setFirstName(string $firstName): void { $this->firstName = $firstName; }
    public function setLastName(string $lastName): void { $this->lastName = $lastName; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }
}
?>
