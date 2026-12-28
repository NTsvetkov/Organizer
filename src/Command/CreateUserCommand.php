<?php

namespace App\Command;

use App\Entity\User;
use App\Service\UserPasswordManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The first user can only be created here, so that nobody else can do it first through the site.
 */
#[AsCommand(name: 'app:user:create', description: 'Create a user, for example the first one.')]
final class CreateUserCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordManager $passwordManager,
        private readonly PasswordPrompt $passwordPrompt,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /** @var QuestionHelper $questionHelper */
        $questionHelper = $this->getHelper('question');
        $name = trim((string) $questionHelper->ask($input, $output, new Question('Име: ')));
        $email = trim((string) $questionHelper->ask($input, $output, new Question('Имейл: ')));
        if ('' === $name || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $output->writeln('<error>Въведи име и валиден имейл адрес.</error>');

            return Command::INVALID;
        }

        $user = (new User())->setFullname($name)->setEmail($email)->setIsVerified(true);
        $errors = $this->validator->validate($user);
        if (count($errors) > 0) {
            $output->writeln('<error>' . $errors[0]->getMessage() . '</error>');

            return Command::FAILURE;
        }

        $plainPassword = $this->passwordPrompt->ask($questionHelper, $input, $output);
        if (null === $plainPassword) {
            $output->writeln('<error>Паролите не съвпадат. Потребителят не е създаден.</error>');

            return Command::FAILURE;
        }

        $this->passwordManager->setPlainPassword($user, $plainPassword);
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $output->writeln(sprintf('<info>Потребителят %s е създаден.</info>', $email));

        return Command::SUCCESS;
    }
}
