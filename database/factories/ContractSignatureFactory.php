<?php

namespace Database\Factories;

use App\Enums\SignerType;
use App\Models\Contract;
use App\Models\ContractSignature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractSignature>
 */
class ContractSignatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'signer_type' => SignerType::Admin,
            'signer_name' => fake()->name(),
            'signature_image' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=',
            'signed_at' => now(),
            'ip_address' => fake()->ipv4(),
            'user_agent' => 'Test/1.0',
        ];
    }

    public function forContract(Contract $contract): static
    {
        return $this->state(fn () => ['contract_id' => $contract->id]);
    }

    public function asClient(): static
    {
        return $this->state(fn () => ['signer_type' => SignerType::Client]);
    }
}
