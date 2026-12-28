<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Service\UserPasswordManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

#[AsCommand(name: 'app:user:reset-password', description: 'Set a new password for an existing user.')]
final class ResetUserPasswordCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordManager $passwordManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::OPTIONAL, 'Email address of the user whose password will be changed.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var QuestionHelper $questionHelper */
        $questionHelper = $this->getHelper('question');
        $email = $input->getArgument('email');

        if (!is_string($email) || '' === trim($email)) {
            $email = $questionHelper->ask($input, $output, new Question('Имейл на потребителя: '));
        }

        if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $output->writeln('<error>Въведи валиден имейл адрес.</error>');

            return Command::INVALID;
        }

        $user = $this->userRepository->findOneBy(['email' => $email]);
        if (!$user instanceof User) {
            $output->writeln('<error>Няма потребител с този имейл.</error>');

            return Command::FAILURE;
        }

        $passwordQuestion = new Question('Нова парола (скрита): ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setValidator(function (mixed $password): string {
            if (!is_string($password) || mb_strlen($password) < UserPasswordManager::MINIMUM_LENGTH) {
                throw new \RuntimeException(sprintf('Паролата трябва да съдържа поне %d символа.', UserPasswordManager::MINIMUM_LENGTH));
            }

            return $password;
        });
        $passwordQuestion->setMaxAttempts(3);
        $plainPassword = $questionHelper->ask($input, $output, $passwordQuestion);

        $confirmationQuestion = new Question('Повтори новата парола (скрита): ');
        $confirmationQuestion->setHidden(true);
        $confirmation = $questionHelper->ask($input, $output, $confirmationQuestion);
        if (!is_string($confirmation) || !hash_equals($plainPassword, $confirmation)) {
            $output->writeln('<error>Паролите не съвпадат. Няма направена промяна.</error>');

            return Command::FAILURE;
        }

        $this->passwordManager->setPlainPassword($user, $plainPassword);
        $this->entityManager->flush();

        $output->writeln(sprintf('<info>Паролата за %s е сменена.</info>', $user->getEmail()));

        return Command::SUCCESS;
    }
}
