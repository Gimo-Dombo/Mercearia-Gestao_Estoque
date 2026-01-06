CREATE DATABASE  IF NOT EXISTS `restaurante` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `restaurante`;
-- MySQL dump 10.13  Distrib 8.0.38, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: restaurante
-- ------------------------------------------------------
-- Server version	9.2.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Temporary view structure for view `view_fluxo_caixa_diario`
--

DROP TABLE IF EXISTS `view_fluxo_caixa_diario`;
/*!50001 DROP VIEW IF EXISTS `view_fluxo_caixa_diario`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_fluxo_caixa_diario` AS SELECT 
 1 AS `data`,
 1 AS `entradas`,
 1 AS `saidas`,
 1 AS `saldo`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `view_pedidos_ativos`
--

DROP TABLE IF EXISTS `view_pedidos_ativos`;
/*!50001 DROP VIEW IF EXISTS `view_pedidos_ativos`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_pedidos_ativos` AS SELECT 
 1 AS `id`,
 1 AS `codigo_pedido`,
 1 AS `nome_cliente`,
 1 AS `tipo_pedido`,
 1 AS `status`,
 1 AS `valor_total`,
 1 AS `data_pedido`,
 1 AS `mesa_numero`,
 1 AS `mesa_nome`,
 1 AS `responsavel_nome`,
 1 AS `minutos_espera`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `view_comandas_abertas`
--

DROP TABLE IF EXISTS `view_comandas_abertas`;
/*!50001 DROP VIEW IF EXISTS `view_comandas_abertas`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `view_comandas_abertas` AS SELECT 
 1 AS `id`,
 1 AS `data_abertura`,
 1 AS `mesa_numero`,
 1 AS `mesa_nome`,
 1 AS `cliente_nome`,
 1 AS `total`,
 1 AS `cliente_id`,
 1 AS `funcionario_id`,
 1 AS `funcionario_nome`,
 1 AS `localizacao`*/;
SET character_set_client = @saved_cs_client;

--
-- Final view structure for view `view_fluxo_caixa_diario`
--

/*!50001 DROP VIEW IF EXISTS `view_fluxo_caixa_diario`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_fluxo_caixa_diario` AS select cast(`f`.`data_registro` as date) AS `data`,sum((case when (`f`.`tipo` = 'entrada') then `f`.`valor` else 0 end)) AS `entradas`,sum((case when (`f`.`tipo` = 'saida') then `f`.`valor` else 0 end)) AS `saidas`,sum((case when (`f`.`tipo` = 'entrada') then `f`.`valor` else -(`f`.`valor`) end)) AS `saldo` from `fluxo_caixa` `f` group by cast(`f`.`data_registro` as date) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `view_pedidos_ativos`
--

/*!50001 DROP VIEW IF EXISTS `view_pedidos_ativos`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_pedidos_ativos` AS select `p`.`id` AS `id`,`p`.`codigo_pedido` AS `codigo_pedido`,`p`.`nome_cliente` AS `nome_cliente`,`p`.`tipo_pedido` AS `tipo_pedido`,`p`.`status` AS `status`,`p`.`valor_total` AS `valor_total`,`p`.`data_pedido` AS `data_pedido`,`m`.`numero` AS `mesa_numero`,`m`.`nome` AS `mesa_nome`,`u`.`nome` AS `responsavel_nome`,timestampdiff(MINUTE,`p`.`data_pedido`,now()) AS `minutos_espera` from ((`pedidos` `p` left join `mesas` `m` on((`p`.`mesa_id` = `m`.`id`))) left join `usuarios` `u` on((`p`.`usuario_id` = `u`.`id`))) where (`p`.`status` in ('pendente','confirmado','preparando','pronto')) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `view_comandas_abertas`
--

/*!50001 DROP VIEW IF EXISTS `view_comandas_abertas`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `view_comandas_abertas` AS select `c`.`id` AS `id`,`c`.`data_abertura` AS `data_abertura`,`m`.`numero` AS `mesa_numero`,`m`.`nome` AS `mesa_nome`,`cli`.`nome` AS `cliente_nome`,ifnull(sum((`ic`.`quantidade` * `ic`.`preco_unitario`)),0) AS `total`,`c`.`cliente_id` AS `cliente_id`,`c`.`funcionario_id` AS `funcionario_id`,`u`.`nome` AS `funcionario_nome`,`m`.`localizacao` AS `localizacao` from ((((`comandas` `c` join `mesas` `m` on((`c`.`mesa_id` = `m`.`id`))) left join `clientes` `cli` on((`c`.`cliente_id` = `cli`.`id`))) join `usuarios` `u` on((`c`.`funcionario_id` = `u`.`id`))) left join `itens_comanda` `ic` on((`c`.`id` = `ic`.`comanda_id`))) where (`c`.`status` = 'aberta') group by `c`.`id` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Dumping routines for database 'restaurante'
--
/*!50003 DROP FUNCTION IF EXISTS `calcular_horas_noturnas` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` FUNCTION `calcular_horas_noturnas`(
    p_hora_entrada TIME,
    p_hora_saida TIME,
    p_inicio_noturno TIME,
    p_fim_noturno TIME
) RETURNS decimal(5,2)
    DETERMINISTIC
BEGIN
    DECLARE v_horas_noturnas DECIMAL(5,2) DEFAULT 0.00;
    
    IF (p_hora_entrada < p_fim_noturno OR p_hora_entrada >= p_inicio_noturno) THEN
        IF p_hora_saida > p_hora_entrada THEN
            IF p_hora_entrada >= p_inicio_noturno AND p_hora_saida <= '23:59:59' THEN
                SET v_horas_noturnas = TIMESTAMPDIFF(MINUTE, p_hora_entrada, p_hora_saida) / 60.0;
            ELSEIF p_hora_entrada >= p_inicio_noturno AND p_hora_saida <= p_fim_noturno THEN
                SET v_horas_noturnas = TIMESTAMPDIFF(MINUTE, p_hora_entrada, '23:59:59') / 60.0;
                SET v_horas_noturnas = v_horas_noturnas + TIMESTAMPDIFF(MINUTE, '00:00:00', p_hora_saida) / 60.0;
            ELSE
                SET v_horas_noturnas = 0.5 * TIMESTAMPDIFF(MINUTE, p_hora_entrada, p_hora_saida) / 60.0;
            END IF;
        END IF;
    END IF;
    
    RETURN v_horas_noturnas;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `AddColumnsIfNotExists` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `AddColumnsIfNotExists`()
BEGIN
    -- Coluna status
    IF NOT EXISTS(
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'usuarios' 
        AND COLUMN_NAME = 'status'
    ) THEN
        ALTER TABLE usuarios 
        ADD COLUMN status ENUM('ativo', 'inativo', 'suspenso') DEFAULT 'ativo';
    END IF;
    
    -- Coluna ultimo_login
    IF NOT EXISTS(
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'usuarios' 
        AND COLUMN_NAME = 'ultimo_login'
    ) THEN
        ALTER TABLE usuarios 
        ADD COLUMN ultimo_login DATETIME;
    END IF;
    
    -- Coluna ip_ultimo_login
    IF NOT EXISTS(
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'usuarios' 
        AND COLUMN_NAME = 'ip_ultimo_login'
    ) THEN
        ALTER TABLE usuarios 
        ADD COLUMN ip_ultimo_login VARCHAR(45);
    END IF;
    
    -- Coluna foto_perfil
    IF NOT EXISTS(
        SELECT * FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
        AND TABLE_NAME = 'usuarios' 
        AND COLUMN_NAME = 'foto_perfil'
    ) THEN
        ALTER TABLE usuarios 
        ADD COLUMN foto_perfil longblob;
    END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 DROP PROCEDURE IF EXISTS `calcular_horarios_presenca` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_0900_ai_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `calcular_horarios_presenca`(IN p_presenca_id INT)
BEGIN
    DECLARE v_hora_entrada TIME;
    DECLARE v_hora_saida TIME;
    DECLARE v_data DATE;
    DECLARE v_carga_horaria DECIMAL(4,2);
    DECLARE v_horas_trab DECIMAL(5,2);
    DECLARE v_horas_extras DECIMAL(5,2);
    DECLARE v_horas_noturnas DECIMAL(5,2);
    DECLARE v_inicio_noturno TIME;
    DECLARE v_fim_noturno TIME;
    
    -- Obter dados do registro de ponto
    SELECT hora_entrada, hora_saida, data, f.carga_horaria_diaria
    INTO v_hora_entrada, v_hora_saida, v_data, v_carga_horaria
    FROM presencas p
    JOIN funcionarios f ON p.funcionario_id = f.id
    WHERE p.id = p_presenca_id;
    
    -- Obter configurações de horário noturno
    SELECT hora_inicio_noturno, hora_fim_noturno
    INTO v_inicio_noturno, v_fim_noturno
    FROM config_horarios
    LIMIT 1;
    
    -- Calcular horas trabalhadas totais (em horas)
    SET v_horas_trab = TIMESTAMPDIFF(MINUTE, 
                                   TIMESTAMP(v_data, v_hora_entrada), 
                                   TIMESTAMP(v_data, v_hora_saida)
                                  ) / 60.0;
    
    -- Calcular horas extras (horas trabalhadas além da carga horária diária)
    SET v_horas_extras = GREATEST(v_horas_trab - v_carga_horaria, 0);
    
    -- Calcular horas noturnas
    SET v_horas_noturnas = calcular_horas_noturnas(v_hora_entrada, v_hora_saida, v_inicio_noturno, v_fim_noturno);
    
    -- Atualizar o registro de ponto
    UPDATE presencas
    SET horas_trabalhadas = v_horas_trab,
        horas_extras = v_horas_extras,
        horas_noturnas = v_horas_noturnas,
        horas_devidas = GREATEST(v_carga_horaria - v_horas_trab, 0)
    WHERE id = p_presenca_id;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2025-07-02 18:21:19
