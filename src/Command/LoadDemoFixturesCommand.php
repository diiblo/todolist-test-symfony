<?php

namespace App\Command;

use App\Entity\Item;
use App\Entity\Todo;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:fixtures:load',
    description: 'Load demo fixtures for users, todos and items.',
)]
class LoadDemoFixturesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption(
            'reset',
            null,
            InputOption::VALUE_NONE,
            'Remove existing users, todos and items before loading fixtures.'
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($input->getOption('reset')) {
            $this->resetData();
            $io->note('Existing users, todos and items have been removed.');
        }

        if ($this->dataAlreadyLoaded()) {
            $io->warning('Fixtures are already loaded. Use --reset to reload them.');

            return Command::SUCCESS;
        }

        $this->loadUsersWithTodos();
        $this->entityManager->flush();

        $io->success('Fixtures loaded successfully. Admin login: admin@example.com / password123');

        return Command::SUCCESS;
    }

    private function resetData(): void
    {
        $this->entityManager->createQuery('DELETE FROM App\Entity\Item i')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\Todo t')->execute();
        $this->entityManager->createQuery('DELETE FROM App\Entity\User u')->execute();
    }

    private function dataAlreadyLoaded(): bool
    {
        $count = (int) $this->entityManager
            ->createQuery('SELECT COUNT(u.id) FROM App\Entity\User u')
            ->getSingleScalarResult();

        return $count > 0;
    }

    private function loadUsersWithTodos(): void
    {
        $users = [
            [
                'firstName' => 'Admin',
                'lastName' => 'Root',
                'email' => 'admin@example.com',
                'password' => 'password123',
                'birthdayAt' => new \DateTimeImmutable('1985-03-24'),
                'roles' => ['ROLE_ADMIN'],
                'todos' => [
                    [
                        'title' => 'Administration',
                        'items' => [
                            ['name' => 'Review user list', 'content' => 'Check newly registered accounts'],
                            ['name' => 'Audit module access', 'content' => 'Verify role based restrictions'],
                        ],
                    ],
                ],
            ],
            [
                'firstName' => 'Alice',
                'lastName' => 'Martin',
                'email' => 'alice@example.com',
                'password' => 'password123',
                'birthdayAt' => new \DateTimeImmutable('1992-05-17'),
                'roles' => ['ROLE_USER'],
                'todos' => [
                    [
                        'title' => 'Groceries',
                        'items' => [
                            ['name' => 'Buy vegetables', 'content' => 'Tomatoes, carrots, onions'],
                            ['name' => 'Get bread', 'content' => 'Whole grain loaf'],
                        ],
                    ],
                    [
                        'title' => 'Weekend planning',
                        'items' => [
                            ['name' => 'Book train tickets', 'content' => 'Round trip for Saturday'],
                            ['name' => 'Confirm dinner reservation', 'content' => 'Call restaurant at 6 PM'],
                        ],
                    ],
                ],
            ],
            [
                'firstName' => 'Bob',
                'lastName' => 'Dupont',
                'email' => 'bob@example.com',
                'password' => 'password123',
                'birthdayAt' => new \DateTimeImmutable('1988-11-02'),
                'roles' => ['ROLE_USER'],
                'todos' => [
                    [
                        'title' => 'Work sprint',
                        'items' => [
                            ['name' => 'Prepare demo', 'content' => 'Slides for Monday stand-up'],
                            ['name' => 'Refactor auth flow', 'content' => 'Reduce duplicate checks'],
                        ],
                    ],
                ],
            ],
        ];

        foreach ($users as $userData) {
            $user = new User();
            $user
                ->setFirstName($userData['firstName'])
                ->setLastName($userData['lastName'])
                ->setEmail($userData['email'])
                ->setBirthdayAt($userData['birthdayAt'])
                ->setRoles($userData['roles']);

            $user->setPassword($this->passwordHasher->hashPassword($user, $userData['password']));

            $this->entityManager->persist($user);

            foreach ($userData['todos'] as $todoData) {
                $todo = new Todo();
                $todo
                    ->setTitle($todoData['title'])
                    ->setOwner($user);

                $this->entityManager->persist($todo);

                foreach ($todoData['items'] as $itemData) {
                    $item = new Item();
                    $item
                        ->setName($itemData['name'])
                        ->setContent($itemData['content'])
                        ->setCreatedAt(new \DateTimeImmutable())
                        ->setTodo($todo);

                    $this->entityManager->persist($item);
                }
            }
        }
    }
}
