<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;

class ChatController extends AbstractController
{
    public function __construct(
        #[Autowire(service: 'ai.agent.default')]
        private AgentInterface $agent
    ) {
    }

    #[Route('/assistant-ia', name: 'app_chat', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $answer = null;
        $question = '';

        if ($request->isMethod('POST')) {

            // Vérification CSRF
            if (!$this->isCsrfTokenValid(
                'chat_message',
                $request->request->get('_token')
            )) {
                throw $this->createAccessDeniedException(
                    'Jeton de sécurité invalide.'
                );
            }

            $question = trim(
                $request->request->get('message', '')
            );

            if ($question !== '' && mb_strlen($question) <= 1000) {

                try {
                    $messages = new MessageBag(
                        Message::forSystem(
                            "Tu es l'assistant intelligent d'une bibliothèque. " .
                            "Tu aides les étudiants à rechercher des livres, " .
                            "comprendre les réservations et les emprunts. " .
                            "Réponds toujours en français. " .
                            "Ne prétends pas connaître la disponibilité réelle " .
                            "des livres si tu n'as pas accès au catalogue."
                        ),
                        Message::ofUser($question)
                    );

                    $result = $this->agent->call($messages);

                    $answer = $result->getContent();

                } catch (\Throwable $e) {

                    $this->addFlash(
                        'error',
                        'Le service IA est momentanément indisponible. ' .
                        'Vérifiez votre clé API et vos crédits OpenAI.'
                    );
                }

            } else {
                $this->addFlash(
                    'warning',
                    'Veuillez saisir une question de 1 à 1000 caractères.'
                );
            }
        }

        return $this->render('chat/index.html.twig', [
            'question' => $question,
            'answer' => $answer,
        ]);
    }
}
