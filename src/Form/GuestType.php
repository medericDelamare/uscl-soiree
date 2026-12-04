<?php

namespace App\Form;

use App\Entity\Guest;
use App\Enum\Meal;
use App\Event\EventInfo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class GuestType extends AbstractType
{
    public function __construct(private readonly EventInfo $event)
    {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class, ['label' => 'Prénom', 'attr' => ['autocomplete' => 'off', 'maxlength' => 80]])
            ->add('lastName', TextType::class, ['label' => 'Nom', 'attr' => ['autocomplete' => 'off', 'maxlength' => 80]])
            ->add('child', ChoiceType::class, [
                'label' => 'Tarif',
                'choices' => ['Adulte' => false, sprintf('Enfant (moins de %d ans)', $this->event->childMaxAge + 1) => true],
                'expanded' => true,
                'placeholder' => false,
                'attr' => ['data-category' => ''],
            ])
            ->add('meal', EnumType::class, [
                'class' => Meal::class,
                'label' => 'Plat',
                'choice_label' => fn (Meal $m) => $m->label(),
                'expanded' => true,
                'placeholder' => false,
            ])
            ->add('comment', TextType::class, [
                'label' => 'Régime ou allergie (facultatif)',
                'required' => false,
                'attr' => ['maxlength' => 255, 'placeholder' => 'Végétarien, sans gluten, allergie aux arachides…', 'autocomplete' => 'off'],
            ]);

        if ($options['with_card']) {
            $builder->add('cardNumber', IntegerType::class, [
                'label' => 'N° du carton remis',
                'required' => false,
                'attr' => ['min' => 1, 'inputmode' => 'numeric', 'placeholder' => 'Ex. 42', 'autocomplete' => 'off'],
                'help' => 'Facultatif : numéro imprimé sur le carton remis à cette personne.',
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Guest::class, 'with_card' => false]);
    }
}
