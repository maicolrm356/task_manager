<?php

namespace App\Form;

use App\Entity\Task;
use App\Entity\User;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class TaskType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class)
            ->add('description', TextareaType::class, ['required' => false])
            ->add('status', ChoiceType::class, [
                'choices' => [
                    'Pendiente' => 'pendiente',
                    'En progreso' => 'en progreso',
                    'Completada' => 'completada',
                ]
            ])
            ->add('priority', ChoiceType::class, [
                'choices' => [
                    'Baja' => 'baja',
                    'Media' => 'media',
                    'Alta' => 'alta',
                ]
            ])
            ->add('dueDate', DateTimeType::class, [
                'widget' => 'single_text',
                'required' => false,
            ])
            ->add('assignedTo', EntityType::class, [
                'class' => User::class,
                'choice_label' => 'email',
                'required' => false,
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Task::class,
            // Las API REST puras con JWT estricto no usan/ni necesitan CSRF porque las peticiones falsificadas no llevan headers Authorization automáticamente.
            // Para poder validar exitosamente en este ambiente Stateless, lo deshabilitamos explicitamente.
            'csrf_protection' => false,
            'allow_extra_fields' => true, // To accept arbitrary tags json
        ]);
    }
}
